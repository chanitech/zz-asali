<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Actions\Orders\TransitionOrder;
use App\Actions\Payments\MarkPaymentPaid;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\Orders\InvoicePdf;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->updateStatusAction(),
            $this->confirmPaymentAction(),
            $this->cancelAction(),
            $this->downloadAction('invoice', 'Invoice', Heroicon::DocumentText, fn (InvoicePdf $pdf, Order $record) => $pdf->render($record)),
            $this->downloadAction('packingSlip', 'Packing slip', Heroicon::ClipboardDocumentList, fn (InvoicePdf $pdf, Order $record) => $pdf->renderPackingSlip($record)),
        ];
    }

    private function updateStatusAction(): Action
    {
        return Action::make('updateStatus')
            ->label('Update status')
            ->icon(Heroicon::ArrowPath)
            ->color('gray')
            ->visible(fn (Order $record) => $record->status->allowedTransitions() !== [])
            ->schema(fn (Order $record) => [
                Select::make('status')
                    ->label('New status')
                    ->options(collect($record->status->allowedTransitions())->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->getLabel()]))
                    ->native(false)
                    ->required(),
                Textarea::make('note')
                    ->label('Note')
                    ->helperText('Shown to the customer on some updates (e.g. cancellation).')
                    ->rows(2),
            ])
            ->action(function (array $data, Order $record) {
                try {
                    app(TransitionOrder::class)->handle($record, OrderStatus::from($data['status']), auth()->user(), $data['note'] ?: null);
                } catch (InvalidOrderTransition $e) {
                    Notification::make()->title('Could not update the order')->body($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title('Order updated')->success()->send();
            });
    }

    private function confirmPaymentAction(): Action
    {
        return Action::make('confirmPayment')
            ->label('Confirm payment')
            ->icon(Heroicon::Banknotes)
            ->color('success')
            ->visible(fn (Order $record) => ! $record->isPaid()
                && $record->payment_method === PaymentMethod::ManualMobileMoney
                && $record->payments->contains(fn ($payment) => $payment->status === PaymentStatus::Pending))
            ->requiresConfirmation()
            ->modalDescription('Confirm that this mobile money payment has been received. This cannot be undone.')
            ->schema([
                TextInput::make('reference')
                    ->label('Payment reference')
                    ->helperText('The SMS/transaction reference the customer sent, if you have it.'),
                Textarea::make('note')->rows(2),
            ])
            ->action(function (array $data, Order $record) {
                $payment = $record->payments->firstWhere('status', PaymentStatus::Pending);

                app(MarkPaymentPaid::class)->handle($payment, $data['reference'] ?: null, auth()->user(), $data['note'] ?: null);

                Notification::make()->title('Payment confirmed')->success()->send();
            });
    }

    private function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancel order')
            ->icon(Heroicon::XCircle)
            ->color('danger')
            ->visible(fn (Order $record) => $record->status->canTransitionTo(OrderStatus::Cancelled))
            ->requiresConfirmation()
            ->modalDescription('This restocks the items and cannot be undone.')
            ->schema([
                Textarea::make('note')->label('Reason (shown to the customer)')->rows(2),
            ])
            ->action(function (array $data, Order $record) {
                app(TransitionOrder::class)->handle($record, OrderStatus::Cancelled, auth()->user(), $data['note'] ?: null);

                Notification::make()->title('Order cancelled')->success()->send();
            });
    }

    private function downloadAction(string $name, string $label, string|Heroicon $icon, \Closure $render): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color('gray')
            ->action(fn (InvoicePdf $pdf, Order $record) => response()->streamDownload(
                fn () => print $render($pdf, $record)->output(),
                str($label)->slug()."-{$record->number}.pdf",
            ));
    }
}
