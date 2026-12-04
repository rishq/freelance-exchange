/* Подряд — клиентские улучшения. Вся бизнес-логика остаётся на сервере. */

(function () {
    "use strict";

    /* Тень у шапки при прокрутке */
    var header = document.querySelector("[data-header]");
    if (header) {
        var onScroll = function () {
            header.classList.toggle("is-scrolled", window.scrollY > 8);
        };
        onScroll();
        window.addEventListener("scroll", onScroll, { passive: true });
    }

    /* Мобильное меню */
    var toggle = document.querySelector("[data-nav-toggle]");
    var nav = document.getElementById("primary-nav");
    if (toggle && nav) {
        toggle.addEventListener("click", function () {
            var open = nav.classList.toggle("is-open");
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
        });

        nav.addEventListener("click", function (event) {
            if (event.target.tagName === "A") {
                nav.classList.remove("is-open");
                toggle.setAttribute("aria-expanded", "false");
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && nav.classList.contains("is-open")) {
                nav.classList.remove("is-open");
                toggle.setAttribute("aria-expanded", "false");
                toggle.focus();
            }
        });
    }

    /* Подтверждение необратимых действий */
    document.querySelectorAll("[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.getAttribute("data-confirm"))) {
                event.preventDefault();
            }
        });
    });

    /* Счётчик символов: <textarea data-counter="counter-id" maxlength="..."> */
    document.querySelectorAll("[data-counter]").forEach(function (field) {
        var target = document.getElementById(field.getAttribute("data-counter"));
        if (!target) return;

        var max = field.getAttribute("maxlength");
        var update = function () {
            var length = field.value.length;
            target.textContent = max ? length + " / " + max : String(length);
            target.classList.toggle("is-over", max ? length > Number(max) : false);
        };

        update();
        field.addEventListener("input", update);
    });

    /* Один клик — одна отправка формы */
    document.querySelectorAll("form[method='post']").forEach(function (form) {
        form.addEventListener("submit", function () {
            var button = form.querySelector("button[type='submit']");
            if (!button) return;
            window.setTimeout(function () {
                button.disabled = true;
                button.classList.add("is-disabled");
            }, 0);
        });
    });

    /* Фокус на первом поле с ошибкой */
    var invalid = document.querySelector(".field.has-error .input, .field.has-error .textarea, .field.has-error .select");
    if (invalid) {
        invalid.focus({ preventScroll: true });
        invalid.scrollIntoView({ block: "center", behavior: "smooth" });
    }

    /* Автоотправка фильтров */
    document.querySelectorAll("[data-autosubmit]").forEach(function (field) {
        field.addEventListener("change", function () {
            field.form.submit();
        });
    });
})();
