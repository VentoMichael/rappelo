import pushNotifications from './push-notifications';
import revealErrors from './reveal-errors';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('pushNotifications', pushNotifications);
});

document.addEventListener('livewire:init', revealErrors);
