import { Alpine, Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';
import countUp from './count-up';
import heroSlider from './hero-slider';

// Livewire bundles its own Alpine; starting a second copy would conflict.
window.Alpine = Alpine;

Alpine.data('countUp', countUp);
Alpine.data('heroSlider', heroSlider);

Livewire.start();
