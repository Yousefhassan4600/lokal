/**
 * Storefront entry: Livewire (with its bundled Alpine) plus the few Alpine components the
 * shop needs. The 3D engine is imported lazily by the showroom component only.
 */
import '../css/store.css';
import { Alpine, Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { otp, toast } from './store/alpine';
import { showroom } from './store/showroom';

Alpine.data('toast', toast as never);
Alpine.data('otp', otp as never);
Alpine.data('showroom', showroom as never);
Livewire.start();
