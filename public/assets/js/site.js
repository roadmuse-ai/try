(function () {
    var toggle = document.querySelector("[data-nav-toggle]");
    var nav = document.querySelector("[data-nav]");

    document.documentElement.classList.add("js");

    function setOpen(open) {
        if (!toggle || !nav) {
            return;
        }
        nav.classList.toggle("is-open", open);
        toggle.setAttribute("aria-expanded", open ? "true" : "false");
        toggle.textContent = open ? "Close" : "Menu";
    }

    if (toggle && nav) {
        toggle.addEventListener("click", function () {
            setOpen(toggle.getAttribute("aria-expanded") !== "true");
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                setOpen(false);
            }
        });
    }

    var slip = document.querySelector("[data-slip-prompt]");
    document.querySelectorAll("[data-prompt]").forEach(function (button) {
        button.addEventListener("click", function () {
            if (slip) {
                slip.textContent = button.getAttribute("data-prompt") || "";
            }
            document.querySelectorAll("[data-prompt]").forEach(function (other) {
                var selected = other === button;
                other.classList.toggle("is-selected", selected);
                other.setAttribute("aria-pressed", selected ? "true" : "false");
            });
        });
    });

    var copyButton = document.querySelector("[data-copy]");
    if (copyButton) {
        var original = copyButton.textContent;
        copyButton.addEventListener("click", function () {
            var selector = copyButton.getAttribute("data-copy");
            var target = selector ? document.querySelector(selector) : null;
            var text = target ? target.textContent.trim() : "";
            if (!text || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(text).then(function () {
                copyButton.textContent = "Copied";
                window.setTimeout(function () {
                    copyButton.textContent = original;
                }, 1600);
            }).catch(function () {
                copyButton.textContent = "Select the paragraph to copy it";
            });
        });
    }
})();
