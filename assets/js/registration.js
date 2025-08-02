document.addEventListener('DOMContentLoaded', function() {
    // Ініціалізація Select2 для професій
    jQuery('#profession').select2({
        ajax: {
            url: yotuPluginData.pluginUrl + 'professions.json',
            dataType: 'json',
            delay: 250,
            processResults: function(data) {
                return {
                    results: data
                };
            },
            cache: true
        },
        placeholder: "Seleccione una profesión",
        minimumInputLength: 1
    });

    // Ініціалізація Select2 для міста
    jQuery('#work_area').select2({
        ajax: {
            url: yotuPluginData.pluginUrl + 'assets/cities.json',
            dataType: 'json',
            delay: 250,
            processResults: function(data) {
                return {
                    results: data
                };
            },
            cache: true
        },
        placeholder: "Seleccione una zona",
        minimumInputLength: 1
    });

    const clientForm = document.getElementById('client-form');
    const professionalForm = document.getElementById('professional-form');
    const clientButton = document.querySelector('.tab-button:first-child');
    const professionalButton = document.querySelector('.tab-button:last-child');

    // Функція для показу та приховування форм через класи
    function showForm(activeForm, inactiveForm, activeButton, inactiveButton) {
        activeForm.classList.add('active');
        inactiveForm.classList.remove('active');
        activeButton.classList.add('active');
        inactiveButton.classList.remove('active');
    }

    // Обробка натискання кнопки "Soy cliente"
    clientButton.addEventListener('click', function() {
        showForm(clientForm, professionalForm, clientButton, professionalButton);
    });

    // Обробка натискання кнопки "Soy profesional"
    professionalButton.addEventListener('click', function() {
        showForm(professionalForm, clientForm, professionalButton, clientButton);
    });

    // Встановити за замовчуванням активну форму клієнта
    showForm(clientForm, professionalForm, clientButton, professionalButton);
});
