/**
 * SafeTask — клиентская часть.
 *
 * 1. Проверка форм до отправки (атрибут data-validate): понятные сообщения на русском
 *    вместо стандартных подсказок браузера. Сервер проверяет те же данные повторно.
 * 2. Подтверждение опасных действий (data-confirm).
 * 3. Счётчик символов (data-counter), обновление CAPTCHA, мобильное меню.
 *
 * Скрипт подключается как внешний файл — это требование политики CSP (script-src 'self').
 */
(function () {
    'use strict';

    /**
     * Возвращает текст ошибки для поля или пустую строку, если поле заполнено верно.
     * @param {HTMLInputElement|HTMLSelectElement|HTMLTextAreaElement} field
     * @param {HTMLFormElement} form
     * @returns {string}
     */
    function validateField(field, form) {
        var value = field.type === 'checkbox' ? (field.checked ? '1' : '') : field.value.trim();
        var label = fieldLabel(field);

        if (field.type === 'radio') {
            var group = form.querySelectorAll('input[name="' + field.name + '"]');
            var required = Array.prototype.some.call(group, function (r) { return r.required; });
            var checked = Array.prototype.some.call(group, function (r) { return r.checked; });
            return required && !checked ? 'Выберите один из вариантов.' : '';
        }
        if (field.required && value === '') {
            return field.type === 'checkbox' ? 'Необходимо отметить этот пункт.' : 'Заполните поле «' + label + '».';
        }
        if (value === '') {
            return '';
        }
        if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            return 'Введите корректный адрес электронной почты.';
        }
        if (field.minLength > 0 && value.length < field.minLength) {
            return 'Поле «' + label + '» должно содержать не менее ' + field.minLength + ' символов (сейчас ' + value.length + ').';
        }
        if (field.maxLength > 0 && value.length > field.maxLength) {
            return 'Поле «' + label + '» должно содержать не более ' + field.maxLength + ' символов.';
        }
        if (field.type === 'number') {
            var num = Number(value.replace(',', '.'));
            if (isNaN(num)) {
                return 'Поле «' + label + '» должно быть числом.';
            }
            if (field.min !== '' && num < Number(field.min)) {
                return 'Значение должно быть не меньше ' + field.min + '.';
            }
            if (field.max !== '' && num > Number(field.max)) {
                return 'Значение должно быть не больше ' + field.max + '.';
            }
        }
        if (field.type === 'date' && field.min && value < field.min) {
            return 'Дата не может быть в прошлом.';
        }
        if (field.pattern && !new RegExp('^(?:' + field.pattern + ')$', 'u').test(value)) {
            return field.dataset.msgPattern || 'Поле «' + label + '» имеет неверный формат.';
        }
        if (field.dataset.match) {
            var other = form.querySelector('[name="' + field.dataset.match + '"]');
            if (other && other.value !== field.value) {
                return 'Пароли не совпадают.';
            }
        }
        if (field.dataset.gte) {
            var low = form.querySelector('[name="' + field.dataset.gte + '"]');
            if (low && low.value !== '' && Number(value) < Number(low.value)) {
                return 'Максимальный бюджет не может быть меньше минимального.';
            }
        }
        return '';
    }

    /**
     * Название поля — текст родительского <label> без вложенных элементов.
     * @param {HTMLElement} field
     * @returns {string}
     */
    function fieldLabel(field) {
        var label = field.closest('label');
        if (!label) {
            return field.name;
        }
        var text = '';
        label.childNodes.forEach(function (node) {
            if (node.nodeType === Node.TEXT_NODE) {
                text += node.textContent;
            }
        });
        return text.replace(/[*:]/g, '').trim() || field.name;
    }

    /**
     * Показывает или скрывает ошибку под полем.
     * @param {HTMLElement} field
     * @param {string} message
     */
    function showError(field, message) {
        var container = field.closest('label, fieldset') || field.parentNode;
        var box = container.querySelector('.field-error[data-error-for="' + field.name + '"]') || container.querySelector('.field-error');
        if (!box) {
            box = document.createElement('div');
            box.className = 'field-error';
            box.dataset.errorFor = field.name;
            container.appendChild(box);
        }
        box.textContent = message;
        field.classList.toggle('is-invalid', message !== '');
        field.setAttribute('aria-invalid', message !== '' ? 'true' : 'false');
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        var fields = form.querySelectorAll('input:not([type=hidden]), select, textarea');

        fields.forEach(function (field) {
            var handler = function () {
                if (field.classList.contains('is-invalid') || field.dataset.touched) {
                    showError(field, validateField(field, form));
                }
            };
            field.addEventListener('blur', function (event) {
                field.dataset.touched = '1';
                // Если фокус ушёл на кнопку отправки, не показываем ошибку сейчас:
                // появившийся текст сдвинул бы кнопку и клик «промахнулся» бы мимо неё.
                // Всю форму проверит обработчик submit.
                var next = event.relatedTarget;
                if (next && next.type === 'submit' && next.form === form) {
                    return;
                }
                showError(field, validateField(field, form));
            });
            field.addEventListener('input', handler);
            field.addEventListener('change', handler);
        });

        form.addEventListener('submit', function (event) {
            var firstInvalid = null;
            fields.forEach(function (field) {
                var message = validateField(field, form);
                showError(field, message);
                if (message && !firstInvalid) {
                    firstInvalid = field;
                }
            });
            if (firstInvalid) {
                event.preventDefault();
                event.stopImmediatePropagation();
                firstInvalid.focus();
            }
        });
    });

    // Подтверждение необратимых действий (обработчик регистрируется после валидации).
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // Счётчик символов для полей с ограничением длины.
    document.querySelectorAll('[data-counter]').forEach(function (field) {
        var counter = document.createElement('span');
        counter.className = 'counter';
        field.insertAdjacentElement('afterend', counter);
        var update = function () {
            counter.textContent = field.value.length + ' / ' + field.maxLength;
        };
        field.addEventListener('input', update);
        update();
    });

    // Обновление изображения CAPTCHA без перезагрузки страницы.
    document.querySelectorAll('[data-captcha-refresh]').forEach(function (button) {
        button.addEventListener('click', function () {
            var img = button.parentNode.querySelector('[data-captcha]');
            img.src = img.src.split('?')[0] + '?r=' + Date.now();
        });
    });

    // Мобильное меню.
    var toggle = document.querySelector('[data-toggle="nav"]');
    if (toggle) {
        toggle.addEventListener('click', function () {
            document.getElementById('main-nav').classList.toggle('open');
        });
    }
})();
