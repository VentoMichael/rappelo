import pushNotifications from './push-notifications';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('pushNotifications', pushNotifications);
});
