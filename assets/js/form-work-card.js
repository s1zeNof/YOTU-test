let currentStep = -1; // Индекс текущего шага
let formData = {}; // Данные, собранные с каждого шага
let allSelectedFiles = []; // Загруженные файлы (фотографии)

/**
 * Функция для отображения текущего шага
 */
function displayStep() {
    const stepContainer = document.querySelector('.step-content');
    const step = servicesData.steps[currentStep];
    
    if (!step || !stepContainer) return;

    stepContainer.innerHTML = ''; // Очищаем контейнер от старого контента

    if (!checkConditions(step)) {
        return; // Если шаг не должен быть отображен, прекращаем выполнение
    }

    // Создание контента для текущего шага
    switch (step.type) {
        case 'text_and_photos':
            createTextAreaWithPhotos(step, stepContainer);
            break;
        case 'text':
            createTextInput(step, stepContainer);
            break;
        case 'info':
            createInfoMessage(step, stepContainer);
            break;
        case 'final':
            createFinalMessage(step, stepContainer);
            break;
    }

    // Настроить кнопки для навигации
    configureNavigationButtons();
}

/**
 * Функция для создания текстовой области и блока для фотографий
 */
function createTextAreaWithPhotos(step, stepContainer) {
    // Текстовая область
    const textarea = document.createElement('textarea');
    textarea.name = step.name;
    textarea.placeholder = step.placeholder;
    textarea.classList.add('form-control');
    if (formData[step.name]) textarea.value = formData[step.name];
    stepContainer.appendChild(textarea);

    // Галерея для фотографий
    const photoUploadContainer = document.querySelector('.photo-upload-container');
    if (photoUploadContainer) {
        photoUploadContainer.style.display = 'flex';
        photoUploadContainer.style.flexDirection = 'row';
    }
}

/**
 * Функция для создания текстового поля
 */
function createTextInput(step, stepContainer) {
    const formGroup = document.createElement('div');
    formGroup.classList.add('form-group');
    
    const input = document.createElement('input');
    input.type = 'text';
    input.name = step.name;
    input.id = step.name;
    input.placeholder = step.placeholder || '';
    input.classList.add('form-control');
    if (formData[step.name]) input.value = formData[step.name];
    
    formGroup.appendChild(input);
    stepContainer.appendChild(formGroup);
}

/**
 * Функция для создания информационного сообщения
 */
function createInfoMessage(step, stepContainer) {
    const infoParagraph = document.createElement('p');
    infoParagraph.textContent = step.message || '';
    if (step.css_class) infoParagraph.classList.add(step.css_class);
    stepContainer.appendChild(infoParagraph);
}

/**
 * Функция для создания финального сообщения
 */
function createFinalMessage(step, stepContainer) {
    const finalMessage = document.createElement('p');
    finalMessage.textContent = step.message || '';
    if (step.css_class) finalMessage.classList.add(step.css_class);
    stepContainer.appendChild(finalMessage);
}

/**
 * Функция для настройки кнопок навигации
 */
function configureNavigationButtons() {
    const nextButton = document.querySelector('.btn-next');
    const submitButton = document.querySelector('.btn-submit');
    const prevButton = document.querySelector('.btn-previous');

    if (currentStep === servicesData.steps.length - 1) {
        nextButton.style.display = 'none';
        submitButton.style.display = 'inline-block';
    } else {
        nextButton.style.display = 'inline-block';
        submitButton.style.display = 'none';
    }

    if (prevButton) {
        prevButton.style.display = currentStep > 0 ? 'inline-block' : 'none';
    }
}

/**
 * Функция для нормализации строк
 */
function normalizeString(str) {
    if (!str) return '';
    return str
        .toString()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .trim()
        .toLowerCase();
}

/**
 * Функция для проверки условий отображения шага
 */
function checkConditions(step) {
    if (!step.depends_on) return true;

    for (let key in step.depends_on) {
        const expectedValues = step.depends_on[key];
        const actualValue = formData[key];
        const normalizedActualValue = normalizeString(actualValue);

        if (Array.isArray(expectedValues)) {
            const normalizedExpectedValues = expectedValues.map(val => normalizeString(val));
            if (!normalizedExpectedValues.includes(normalizedActualValue)) return false;
        } else {
            const normalizedExpectedValue = normalizeString(expectedValues);
            if (normalizedActualValue !== normalizedExpectedValue) return false;
        }
    }

    return true;
}

/**
 * Функция для отображения загруженных фотографий
 */
function displayUploadedPhotos(files) {
    const gallery = document.querySelector('.photo-gallery');
    if (!gallery) return;

    gallery.innerHTML = ''; // Очистить галерею

    files.forEach(file => {
        const reader = new FileReader();
        reader.onload = function (e) {
            const slot = document.createElement('div');
            slot.classList.add('photo-slot');
            slot.style.backgroundImage = `url(${e.target.result})`;
            gallery.appendChild(slot);
        };
        reader.readAsDataURL(file);
    });
}

/**
 * Функция для навигации между шагами
 */
function setupStepNavigation() {
    const nextButton = document.querySelector('.btn-next');
    if (nextButton) {
        nextButton.addEventListener('click', function () {
            if (currentStep === -1) {
                storeStepData(0);
                if (!formData['postal_code'] || !formData['service']) {
                    alert('Por favor, complete el código postal y seleccione un servicio.');
                    return;
                }
                checkPostalCodeAndProceed();
            } else {
                storeStepData(currentStep);
                currentStep++;
                displayStep();
            }
            updateUrlStep(currentStep);
        });
    }

    const prevButton = document.querySelector('.btn-previous');
    if (prevButton) {
        prevButton.addEventListener('click', function () {
            if (currentStep > 0) {
                currentStep--;
                displayStep();
            } else {
                currentStep = -1;
                displayFirstStep();
            }
            updateUrlStep(currentStep);
        });
    }
}

/**
 * Функция для проверки почтового кода
 */
function checkPostalCodeAndProceed() {
    fetch(yotuData.ajaxurl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'yotu_check_zip_code',
            yotu_create_work_card_nonce: yotuData.nonce,
            postal_code: formData['postal_code']
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentStep = 0;
            displayStep();
        } else {
            alert(data.data.message || 'Error de código postal');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al verificar el código postal.');
    });
}

/**
 * Функция для сохранения данных текущего шага
 */
function storeStepData(stepIndex) {
    const stepContainer = document.querySelector('.step-content');
    let currentStepInputs = stepContainer.querySelectorAll('input, textarea, select');

    currentStepInputs.forEach(input => {
        if (input.type === 'checkbox') {
            if (!formData[input.name]) formData[input.name] = [];
            if (input.checked) formData[input.name].push(input.value);
            else formData[input.name] = formData[input.name].filter(val => val !== input.value);
        } else if (input.type === 'radio' && input.checked) {
            formData[input.name] = input.value;
        } else if (input.tagName === 'SELECT' || input.type === 'text' || input.tagName === 'TEXTAREA' || input.type === 'hidden') {
            formData[input.name] = input.value;
        }
    });

    console.log(`Stored data at step ${stepIndex + 1}:`, formData);
}

/**
 * Функция для отправки формы
 */
function setupFormSubmission() {
    const form = document.getElementById('work-card-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const submitButton = form.querySelector('.btn-submit');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Cargando...';
        }

        storeStepData(currentStep);

        const formDataObj = new FormData();
        Object.keys(formData).forEach(key => {
            if (Array.isArray(formData[key])) {
                formData[key].forEach(value => formDataObj.append(`${key}[]`, value));
            } else {
                formDataObj.append(key, formData[key]);
            }
        });

        allSelectedFiles.forEach(file => formDataObj.append('photos[]', file));

        formDataObj.append('action', 'yotu_create_work_card');
        formDataObj.append('yotu_create_work_card_nonce', yotuData.nonce);

        fetch(yotuData.ajaxurl, {
            method: 'POST',
            body: formDataObj,
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.token) {
                window.location.href = `/gracias/?token=${encodeURIComponent(data.data.token)}`;
            } else {
                alert(data.data.message || 'Error durante el envío');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al enviar el formulario');
        })
        .finally(() => {
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = 'Enviar';
            }
        });
    });
}