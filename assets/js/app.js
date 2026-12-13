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

    var photoInput = document.getElementById("avatar");
    if (photoInput) {
        var preview = document.querySelector("[data-preview]");
        var original = preview.firstElementChild;
        var photoName = document.querySelector("[data-photo-name]");
        var remove = document.querySelector("[name='remove_avatar']");
        var photoUrl;
        photoInput.addEventListener("change", function () {
            if (photoUrl) URL.revokeObjectURL(photoUrl);
            if (remove) remove.checked = false;
            var file = photoInput.files[0];
            preview.hidden = false;
            photoName.textContent = file ? file.name : "";
            preview.replaceChildren(original);
            if (!file) return;
            if (file.size > 2097152) {
                photoInput.value = "";
                photoName.textContent = "Фото больше 2 МБ. Выберите файл поменьше.";
                return;
            }
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return;
            var image = new Image();
            image.alt = "Новое фото";
            image.className = "avatar";
            photoUrl = URL.createObjectURL(file);
            image.onload = function () {
                if (photoInput.files[0] === file) preview.replaceChildren(image);
            };
            image.src = photoUrl;
        });
        if (remove) remove.addEventListener("change", function () {
            photoInput.value = "";
            photoName.textContent = "";
            preview.replaceChildren(original);
            preview.hidden = remove.checked;
        });
    }

    document.querySelectorAll(".favorite-form").forEach(function (form) {
        form.addEventListener("submit", async function (event) {
            event.preventDefault();
            var button = form.querySelector("button");
            if (button.disabled) return;
            button.disabled = true;
            try {
                var response = await fetch(form.getAttribute("action"), {
                    method: "POST", body: new FormData(form), headers: { Accept: "application/json" }
                });
                if (!response.ok || response.redirected) throw new Error();
                var saved = (await response.json()).saved;
                form.elements.namedItem("action").value = saved ? "remove" : "add";
                var label = saved ? "Убрать из избранного" : "Добавить в избранное";
                button.setAttribute("aria-pressed", String(saved));
                button.setAttribute("aria-label", button.getAttribute("aria-label").replace(button.title, label));
                button.title = label;
                var grid = form.closest("[data-favorites]");
                if (grid && !saved) {
                    var card = form.closest(".task-card");
                    var next = card.nextElementSibling || card.previousElementSibling;
                    card.remove();
                    if (next) next.querySelector(".favorite-button").focus();
                    else {
                        var empty = document.querySelector("[data-favorites-empty]");
                        empty.hidden = false;
                        empty.querySelector("a").focus();
                    }
                }
            } catch (error) {
                window.alert("Не удалось изменить избранное. Обновите страницу и попробуйте снова.");
            } finally {
                button.disabled = false;
            }
        });
    });

    /* Один клик — одна отправка формы */
    document.querySelectorAll("form[method='post']:not(.favorite-form)").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (event.defaultPrevented) return;
            window.setTimeout(function () {
                form.querySelectorAll("button[type='submit']").forEach(function (button) {
                    button.disabled = true;
                    button.classList.add("is-disabled");
                });
            }, 0);
        });
    });

    window.addEventListener("pageshow", function (event) {
        if (!event.persisted) return;
        document.querySelectorAll("button.is-disabled").forEach(function (button) {
            button.disabled = false;
            button.classList.remove("is-disabled");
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
