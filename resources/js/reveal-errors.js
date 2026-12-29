/**
 * After a form is refused, bring its first error into view and put the cursor
 * in the field: on a phone, the field is often above the button just pressed.
 * Folded sections open when they receive the "reveal-error" event.
 */
export default function revealErrors() {
    let submittedForm = null;

    document.addEventListener('submit', (event) => {
        submittedForm = event.target;
    }, true);

    window.Livewire.interceptMessage(({ message, onSuccess }) => {
        onSuccess(({ onRender }) => {
            onRender(() => {
                const form = submittedForm;

                if (! form?.isConnected || ! message.component.el.contains(form)) {
                    return;
                }

                submittedForm = null;

                const error = [...form.querySelectorAll('[data-flux-error]')].find((element) => element.textContent.trim() !== '');

                if (! error) {
                    return;
                }

                error.dispatchEvent(new CustomEvent('reveal-error', { bubbles: true }));

                const field = error.closest('[data-flux-field]') ?? error.parentElement;

                // A folded section needs a moment to open: a hidden field cannot take the cursor.
                setTimeout(() => {
                    field.scrollIntoView({ block: 'center' });
                    field.querySelector('input, textarea, select')?.focus({ preventScroll: true });
                }, 50);
            });
        });
    });
}
