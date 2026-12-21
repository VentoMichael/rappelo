/*
 * Rappelo widget: a floating "Demande d'intervention" button that opens the
 * artisan's form in a panel.
 *   <script src="https://rappelo.be/widget.js" data-artisan="plomberie-dupont" defer></script>
 * Optional: data-label="Prendre rendez-vous", data-color="#2a6fb0".
 */
(function () {
    var script = document.currentScript;
    if (! script || ! script.dataset.artisan || window.__rappeloWidget) {
        return;
    }
    window.__rappeloWidget = true;

    var origin = new URL(script.src).origin;
    var color = script.dataset.color || '#2a6fb0';
    var label = script.dataset.label || "Demande d'intervention";
    var src = origin + '/embed/' + encodeURIComponent(script.dataset.artisan) + '?src=site';

    var button = document.createElement('button');
    button.type = 'button';
    button.textContent = label;
    button.setAttribute('aria-haspopup', 'dialog');
    button.style.cssText = 'position:fixed;right:16px;bottom:16px;z-index:2147483000;border:0;border-radius:999px;padding:14px 20px;' +
        'background:' + color + ';color:#fff;font:600 16px/1.2 system-ui,sans-serif;box-shadow:0 6px 20px rgba(0,0,0,.25);cursor:pointer';

    var overlay = document.createElement('div');
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-label', label);
    overlay.style.cssText = 'position:fixed;inset:0;z-index:2147483001;background:rgba(15,23,42,.55);display:none;align-items:flex-end;justify-content:center';

    var panel = document.createElement('div');
    panel.style.cssText = 'position:relative;width:100%;max-width:560px;height:92vh;background:#fff;border-radius:16px 16px 0 0;overflow:hidden';

    var close = document.createElement('button');
    close.type = 'button';
    close.setAttribute('aria-label', 'Fermer');
    close.textContent = '×';
    close.style.cssText = 'position:absolute;top:6px;right:10px;z-index:1;border:0;background:transparent;font:400 32px/1 system-ui,sans-serif;color:#334155;cursor:pointer';

    var frame = null;

    function open() {
        if (! frame) {
            frame = document.createElement('iframe');
            frame.src = src;
            frame.title = label;
            frame.style.cssText = 'width:100%;height:100%;border:0';
            panel.appendChild(frame);
        }
        overlay.style.display = 'flex';
        document.documentElement.style.overflow = 'hidden';
    }

    function hide() {
        overlay.style.display = 'none';
        document.documentElement.style.overflow = '';
    }

    button.addEventListener('click', open);
    close.addEventListener('click', hide);
    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) {
            hide();
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            hide();
        }
    });

    panel.appendChild(close);
    overlay.appendChild(panel);

    function mount() {
        document.body.appendChild(button);
        document.body.appendChild(overlay);
    }

    if (document.body) {
        mount();
    } else {
        document.addEventListener('DOMContentLoaded', mount);
    }
})();
