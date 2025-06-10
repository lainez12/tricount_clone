document.addEventListener('DOMContentLoaded', () => {
    // Get all "navbar-burger" elements
    const $navbarBurgers = Array.prototype.slice.call(document.querySelectorAll('.navbar-burger'), 0);

    // Add a click event on each of them
    $navbarBurgers.forEach( el => {
        el.addEventListener('click', () => {

            // Get the target from the "data-target" attribute
            const target = el.dataset.target;
            const $target = document.getElementById(target);

            // Toggle the "is-active" class on both the "navbar-burger" and the "navbar-menu"
            el.classList.toggle('is-active');
            $target.classList.toggle('is-active');

        });
    });

});

document.addEventListener('DOMContentLoaded', () => {
    // messages flash générés par PHP et par JS 
    document.querySelectorAll(".flash, .flashes").forEach(flash => {
        const deleteBtn = flash.querySelector(".delete");
        if (deleteBtn) {
            deleteBtn.addEventListener("click", () => {
                flash.style.transition = "opacity 0.4s";
                flash.style.opacity = 0;
                setTimeout(() => {
                    if (flash.parentNode) {
                        flash.parentNode.removeChild(flash);
                    }
                }, 400);
            });
        }
    });
    
    // observateur de mutation pour gérer les messages flash ajoutés dynamiquement
    const flashContainer = document.querySelector("#flashes-container");
    if (flashContainer) {
        const observer = new MutationObserver(mutations => {
            mutations.forEach(mutation => {
                if (mutation.type === 'childList' && mutation.addedNodes.length) {
                    mutation.addedNodes.forEach(node => {
                        if (node.nodeType === 1 && (node.classList.contains('flash') || node.classList.contains('flashes'))) {
                            const deleteBtn = node.querySelector(".delete");
                            if (deleteBtn) {
                                deleteBtn.addEventListener("click", () => {
                                    if (node.parentNode) {
                                        node.parentNode.removeChild(node);
                                    }
                                });
                            }
                        }
                    });
                }
            });
        });
        observer.observe(flashContainer, { childList: true });
    }
});