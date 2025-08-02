jQuery(document).ready(function($) {
    $('#profile-image').on('change', function(e) {
        var fileInput = this;
        if (fileInput.files && fileInput.files[0]) {
            // Додаткові валідації (опціонально)
            var file = fileInput.files[0];
            var validTypes = ['image/jpeg', 'image/png', 'image/gif'];
            var maxSize = 2 * 1024 * 1024; // 2MB

            // Перевірка типу файлу
            if ($.inArray(file.type, validTypes) < 0) {
                alert('Недопустимий тип файлу. Будь ласка, виберіть JPEG, PNG або GIF.');
                return;
            }

            // Перевірка розміру файлу
            if (file.size > maxSize) {
                alert('Файл занадто великий. Максимальний розмір: 2MB.');
                return;
            }

            // Відправляємо форму
            $('#professional-profile-form').submit();
        }
    });
});
