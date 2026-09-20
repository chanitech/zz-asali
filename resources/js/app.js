import { Alpine, Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';

// Livewire bundles its own Alpine; starting a second copy would conflict.
window.Alpine = Alpine;

Livewire.start();
