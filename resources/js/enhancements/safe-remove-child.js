(function () {
    'use strict';

    // Safe Node.prototype.removeChild to prevent "The node to be removed is not a child of this node"
    // during Livewire DOM morphing with dynamic components (e.g. GridStack, charts).
    if (typeof Node !== 'undefined' && Node.prototype && !window._safeRemoveChildPatched) {
        window._safeRemoveChildPatched = true;
        const originalRemoveChild = Node.prototype.removeChild;

        Node.prototype.removeChild = function (child) {
            if (!child) {
                return child;
            }

            try {
                if (child.parentNode === this) {
                    return originalRemoveChild.call(this, child);
                }

                if (child.parentNode) {
                    return originalRemoveChild.call(child.parentNode, child);
                }

                if (typeof child.remove === 'function') {
                    child.remove();
                }

                return child;
            } catch {
                try {
                    if (typeof child.remove === 'function') {
                        child.remove();
                    }
                } catch {}

                return child;
            }
        };
    }
})();
