<?php
/**
 * Вміст вкладки "Foto"
 */

// Перевірка, чи користувач увійшов в систему
if (!is_user_logged_in()) {
    echo '<p>Debe iniciar sesión para ver esta sección.</p>';
    return;
}

$current_user = wp_get_current_user();
$allowed_roles = array('profesional', 'administrator');
$user_roles = $current_user->roles;

if (!array_intersect($allowed_roles, $user_roles)) {
    echo '<p>No tiene acceso a esta sección.</p>';
    return;
}

// Отримуємо збережені фотографії
$photo_ids = get_user_meta($current_user->ID, 'portfolio_photos', true);
if (!is_array($photo_ids)) {
    $photo_ids = array();
}

// Додайте логування для перевірки
error_log('User ID: ' . $current_user->ID . ' has portfolio_photos: ' . implode(', ', $photo_ids));
?>
<div class="yotu-foto-section">
    <!-- <p>Está registrado como <span class="yotu-autonomo-text">Autónomo</span></p> -->
    <div class="yotu-add-photo-container">
        <div class="yotu-add-photo-box" id="yotu-add-photo-box">
            <img src="<?php echo esc_url(home_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/ic_round-plus.svg')); ?>" alt="Añadir foto" class="yotu-plus-icon" style="width: 40px; height: 40px;">
        </div>
    </div>
    <input type="file" id="yotu-portfolio-photo-input" style="display:none;" accept="image/*" multiple>
    <div class="yotu-photo-gallery">
        <?php foreach ($photo_ids as $photo_id) : ?>
            <?php $photo_url = wp_get_attachment_url($photo_id); ?>
            <?php if ($photo_url): ?>
                <div class="yotu-photo-item" data-photo-id="<?php echo esc_attr($photo_id); ?>">
                    <img src="<?php echo esc_url($photo_url); ?>" alt="Foto de portfolio" class="yotu-portfolio-photo">
                    <div class="yotu-photo-actions">
                        <button class="yotu-delete-photo-button">X</button>
                    </div>
                </div>
            <?php else: ?>
                <?php error_log('Failed to get URL for attachment ID: ' . $photo_id); ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Показать диалог выбора файлов при клике на кнопку
    $('#yotu-add-photo-box').on('click', function() {
        $('#yotu-portfolio-photo-input').click();
    });

    // Обработка загрузки файлов
    $('#yotu-portfolio-photo-input').on('change', function() {
        var files = $(this)[0].files;
        var formData = new FormData();
        formData.append('action', 'upload_portfolio_photos');
        formData.append('portfolio_photos_nonce', '<?php echo wp_create_nonce('upload_portfolio_photos'); ?>');

        for (var i = 0; i < files.length; i++) {
            formData.append('portfolio_photos[]', files[i]);
        }

        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                if(response.success) {
                    // Додаємо нові фотографії до галереї
                    response.data.photos.forEach(function(photo) {
                        var photoItem = `
                            <div class="yotu-photo-item" data-photo-id="${photo.id}">
                                <img src="${photo.url}" alt="Foto de portfolio" class="yotu-portfolio-photo">
                                <div class="yotu-photo-actions">
                                    <button class="yotu-delete-photo-button">X</button>
                                </div>
                            </div>
                        `;
                        $('.yotu-photo-gallery').append(photoItem);
                    });
                } else {
                    alert(response.data);
                }
            },
            error: function(xhr, status, error) {
                alert('Error al subir las fotos.');
            }
        });

        // Очистити інпут після завантаження
        $(this).val('');
    });

    // Обработка удаления фотографий (делегування події)
    $('.yotu-photo-gallery').on('click', '.yotu-delete-photo-button', function() {
        var $photoItem = $(this).closest('.yotu-photo-item');
        var photoId = $photoItem.data('photo-id');

        if (confirm('¿Estás seguro de que deseas eliminar esta foto?')) {
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'delete_portfolio_photo',
                    photo_id: photoId,
                    portfolio_photos_nonce: '<?php echo wp_create_nonce('upload_portfolio_photos'); ?>'
                },
                success: function(response) {
                    if(response.success) {
                        // Видаляємо фото з галереї
                        $photoItem.remove();
                    } else {
                        alert(response.data);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Error al eliminar la foto.');
                }
            });
        }
    });
});
</script>

<style>
    .yotu-delete-photo-button {
        position: absolute;
        left: -4.3px;
        top: 0px;
    }
    
    .yotu-photo-actions {
        width: 30px !important;
        height: 30px !important;
    }
</style>
