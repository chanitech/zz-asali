<x-account.layout :title="__('Profile')">
    <div class="max-w-2xl space-y-6">
        <div class="rounded-3xl bg-white p-6 shadow-card sm:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="rounded-3xl bg-white p-6 shadow-card sm:p-8">
            @include('profile.partials.update-password-form')
        </div>

        <div class="rounded-3xl bg-white p-6 shadow-card sm:p-8">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-account.layout>
