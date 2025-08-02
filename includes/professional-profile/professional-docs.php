<?php
// Запобігаємо прямому доступу до файлу
if (!defined('ABSPATH')) {
    exit; // Вихід, якщо файл відкривають напряму
}

$user_id = get_current_user_id();

// Отримання типу користувача: 'autonomo' або 'empresa'
$user_type = get_user_meta($user_id, 'user_type', true);

// Отримання мета-полів залежно від типу користувача
if ($user_type === 'empresa') {
    $company_name = get_user_meta($user_id, 'nombre_empresa', true);
    $cif_number = get_user_meta($user_id, 'cif_number', true);
    $domicilio = get_user_meta($user_id, 'domicilio', true);
    $codigo_postal = get_user_meta($user_id, 'codigo_postal', true); // Нове поле
    $ciudad = get_user_meta($user_id, 'ciudad', true);
    $region = get_user_meta($user_id, 'region', true); // Нове поле
} else { // 'autonomo'
    $nombre = get_user_meta($user_id, 'nombre', true);
    $apellidos = get_user_meta($user_id, 'apellidos', true);
    $direccion_facturas = get_user_meta($user_id, 'direccion_facturas', true);
    $domicilio = get_user_meta($user_id, 'domicilio', true);
    $codigo_postal = get_user_meta($user_id, 'codigo_postal', true); // Нове поле
    $ciudad = get_user_meta($user_id, 'ciudad', true);
    $region = get_user_meta($user_id, 'region', true); // Нове поле
    $nif_number = get_user_meta($user_id, 'nif_number', true);
}

// Отримання шляхів до завантажених файлів
$dni_document_path = get_user_meta($user_id, 'dni_document', true);
$recibo_document_path = get_user_meta($user_id, 'recibo_document', true);
$actividad_document_path = get_user_meta($user_id, 'actividad_document', true);
$cif_document_path = get_user_meta($user_id, 'cif_document', true); // Для 'empresa'
$company_name = get_user_meta($user_id, 'company_name', true);

// Отримання статусів документів
$dni_document_status = get_user_meta($user_id, 'dni_document_status', true) ?: 'pending';
$recibo_document_status = get_user_meta($user_id, 'recibo_document_status', true) ?: 'pending';
$actividad_document_status = get_user_meta($user_id, 'actividad_document_status', true) ?: 'pending';
$cif_document_status = get_user_meta($user_id, 'cif_document_status', true) ?: 'pending'; // Для 'empresa'

// Отримання імен файлів
$dni_document_filename = $dni_document_path ? basename($dni_document_path) : '';
$recibo_document_filename = $recibo_document_path ? basename($recibo_document_path) : '';
$actividad_document_filename = $actividad_document_path ? basename($actividad_document_path) : '';
$cif_document_filename = $cif_document_path ? basename($cif_document_path) : ''; // Для 'empresa'
?>

<!-- Діагностичні Повідомлення -->
<?php if ($user_type === 'autonomo'): ?>
    
<?php elseif ($user_type === 'empresa'): ?>
   
<?php endif; ?>

<form id="professional-docs-form" enctype="multipart/form-data">
    <?php if ($user_type === 'autonomo'): ?>
        <h3>Está registrado como <span style="color: #CE63CC !important;">Autónomo</span></h3>
        
        <!-- Поля для Autonomo -->
        <div class="form-group">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" placeholder="Nombre" value="<?php echo esc_attr($nombre); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
        </div>
        <div class="form-group">
            <label for="apellidos">Apellidos</label>
            <input type="text" id="apellidos" name="apellidos" placeholder="Apellidos" value="<?php echo esc_attr($apellidos); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
        </div>
        
    <?php elseif ($user_type === 'empresa'): ?>
        <h3>Está registrado como <span style="color: #CE63CC !important;">Empresa</span></h3>
        
        <!-- Поля для Empresa -->
        <div class="form-group">
            <label for="company_name">Nombre de la empresa</label>
            <input type="text" id="nombre_empresa" name="nombre_empresa" placeholder="Nombre de la empresa" value="<?php echo esc_attr($company_name); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
        </div>
        <div class="form-group">
            <label for="cif_number">CIF de la empresa</label>
            <input type="text" id="cif_number" name="cif_number" placeholder="CIF de la empresa" value="<?php echo esc_attr($cif_number); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
        </div>
    <?php endif; ?>

    <!-- Загальні поля для обох типів користувачів -->
    <div class="form-group">
        <label for="domicilio">Dirección para las facturas</label>
        <input type="text" id="domicilio" name="domicilio" placeholder="Domicilio" value="<?php echo esc_attr($domicilio); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
    </div>
    
    <!-- Нове поле: Código Postal (над Ciudad) -->
    <div class="form-group">
        <label for="codigo_postal">Código Postal</label>
        <input type="text" id="codigo_postal" name="codigo_postal" placeholder="Código Postal" value="<?php echo esc_attr($codigo_postal); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
    </div>
    
    <div class="form-group">
        <label for="ciudad">Ciudad</label>
        <input type="text" id="ciudad" name="ciudad" placeholder="Ciudad" value="<?php echo esc_attr($ciudad); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
    </div>
    
    <!-- Нове поле: Región (під Ciudad) -->
    <div class="form-group">
        <label for="region">Región</label>
        <input type="text" id="region" name="region" placeholder="Región" value="<?php echo esc_attr($region); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
    </div>
    
    <?php if ($user_type === 'autonomo'): ?>
        <div class="form-group">
            <label for="nif_number">NIF</label>
            <input type="text" id="nif_number" name="nif_number" placeholder="NIF" value="<?php echo esc_attr($nif_number); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
        </div>
    <?php endif; ?>

    <!-- Поля для завантаження документів -->
    <div class="form-group">
        <label for="dni_document_file">Copia escaneada o foto de la parte frontal de tu DNI/NIE</label>
        <div class="file-upload-container">
            <div class="file-upload" id="dni-document-upload-container" onclick="document.getElementById('dni_document_file').click();">
                Seleccionar archivo
            </div>
            <input type="file" id="dni_document_file" name="dni_document_file" accept=".pdf, image/*" style="display: none;">
            <div class="file-upload-filename" id="dni-document-filename" style="margin-top: 10px; text-align: center; <?php echo $dni_document_filename ? '' : 'display: none;'; ?>" onclick="document.getElementById('dni_document_file').click();">
                <?php if ($dni_document_filename): ?>
                    <?php echo esc_html($dni_document_filename); ?>
                <?php endif; ?>
            </div>
            <div class="file-upload-remove" id="dni-document-remove" data-file-type="dni_document" style="display: <?php echo $dni_document_filename ? 'block' : 'none'; ?>; text-align: right; margin-top: 5px; color: #CE63CC; cursor: pointer;">Eliminar</div>
            <p class="status <?php echo esc_attr($dni_document_status); ?>">
                <?php
                echo ($dni_document_status == 'approved') ? 'Aprobado' : (($dni_document_status == 'rejected') ? 'Rechazado' : 'Pendiente');
                ?>
            </p>
        </div>
    </div>

    <?php if ($user_type === 'autonomo'): ?>
        <div class="form-group">
            <label for="recibo_document_file">Último recibo de autónomos o equivalente (HNA, Mutua)</label>
            <div class="file-upload-container">
                <div class="file-upload" id="recibo-document-upload-container" onclick="document.getElementById('recibo_document_file').click();">
                    Seleccionar archivo
                </div>
                <input type="file" id="recibo_document_file" name="recibo_document_file" accept=".pdf, image/*" style="display: none;">
                <div class="file-upload-filename" id="recibo-document-filename" style="margin-top: 10px; text-align: center; <?php echo $recibo_document_filename ? '' : 'display: none;'; ?>" onclick="document.getElementById('recibo_document_file').click();">
                    <?php if ($recibo_document_filename): ?>
                        <?php echo esc_html($recibo_document_filename); ?>
                    <?php endif; ?>
                </div>
                <div class="file-upload-remove" id="recibo-document-remove" data-file-type="recibo_document" style="display: <?php echo $recibo_document_filename ? 'block' : 'none'; ?>; text-align: right; margin-top: 5px; color: #CE63CC; cursor: pointer;">Eliminar</div>
                <p class="status <?php echo esc_attr($recibo_document_status); ?>">
                    <?php
                    echo ($recibo_document_status == 'approved') ? 'Aprobado' : (($recibo_document_status == 'rejected') ? 'Rechazado' : 'Pendiente');
                    ?>
                </p>
            </div>
        </div>

        <div class="form-group">
            <label for="actividad_document_file">Documento de actividad (modelo 036 o 037, IAE, etc)</label>
            <div class="file-upload-container">
                <div class="file-upload" id="actividad-document-upload-container" onclick="document.getElementById('actividad_document_file').click();">
                    Seleccionar archivo
                </div>
                <input type="file" id="actividad_document_file" name="actividad_document_file" accept=".pdf, image/*" style="display: none;">
                <div class="file-upload-filename" id="actividad-document-filename" style="margin-top: 10px; text-align: center; <?php echo $actividad_document_filename ? '' : 'display: none;'; ?>" onclick="document.getElementById('actividad_document_file').click();">
                    <?php if ($actividad_document_filename): ?>
                        <?php echo esc_html($actividad_document_filename); ?>
                    <?php endif; ?>
                </div>
                <div class="file-upload-remove" id="actividad-document-remove" data-file-type="actividad_document" style="display: <?php echo $actividad_document_filename ? 'block' : 'none'; ?>; text-align: right; margin-top: 5px; color: #CE63CC; cursor: pointer;">Eliminar</div>
                <p class="status <?php echo esc_attr($actividad_document_status); ?>">
                    <?php
                    echo ($actividad_document_status == 'approved') ? 'Aprobado' : (($actividad_document_status == 'rejected') ? 'Rechazado' : 'Pendiente');
                    ?>
                </p>
            </div>
        </div>
    <?php elseif ($user_type === 'empresa'): ?>
        <div class="form-group">
            <label for="cif_document_file">CIF e inscripción en el registro mercantil</label>
            <div class="file-upload-container">
                <div class="file-upload" id="cif-document-upload-container" onclick="document.getElementById('cif_document_file').click();">
                    Seleccionar archivo
                </div>
                <input type="file" id="cif_document_file" name="cif_document_file" accept=".pdf,image/*" style="display: none;">
                <div class="file-upload-filename" id="cif-document-filename" style="margin-top: 10px; text-align: center; <?php echo $cif_document_filename ? '' : 'display: none;'; ?>" onclick="document.getElementById('cif_document_file').click();">
                    <?php if ($cif_document_filename): ?>
                        <?php echo esc_html($cif_document_filename); ?>
                    <?php endif; ?>
                </div>
                <div class="file-upload-remove" id="cif-document-remove" data-file-type="cif_document" style="display: <?php echo $cif_document_filename ? 'block' : 'none'; ?>; text-align: right; margin-top: 5px; color: #CE63CC; cursor: pointer;">Eliminar</div>
                <p class="status <?php echo esc_attr($cif_document_status); ?>">
                    <?php
                    echo ($cif_document_status == 'approved') ? 'Aprobado' : (($cif_document_status == 'rejected') ? 'Rechazado' : 'Pendiente');
                    ?>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <?php wp_nonce_field('save_professional_docs', 'professional_docs_nonce'); ?>
    <button type="submit" class="submit-button">Guardar cambios</button>
    <div id="docs-response-message"></div>
</form>

<!-- Діагностичні Повідомлення для Формових Полів -->
<?php if ($user_type === 'autonomo'): ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        console.log('Nombre:', '<?php echo esc_js($nombre); ?>');
        console.log('Apellidos:', '<?php echo esc_js($apellidos); ?>');
    });
    </script>
<?php endif; ?>

<style>
    .submit-button {
        background-color: #78B757;
        color: white;
        border: none;
        padding: 10px 20px;
        font-size: 16px;
        border-radius: 8px;
        cursor: pointer;
        display: inline-block;
        align-items: center;
        justify-content: center;
        margin: 5px;
        text-decoration: none;
    }

    .submit-button i {
        margin-right: 5px;
    }

    /* Додаткові стилі */
    .file-upload-container {
        margin-bottom: 15px;
    }

    .file-upload {
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #e0e0e0;
        border-radius: 8px;
        padding: 16px 0;
        cursor: pointer;
        color: #000;
    }

    .file-upload-filename {
        margin-top: 10px;
        text-align: center;
        cursor: pointer;
    }

    .file-upload-remove {
        color: #CE63CC;
        cursor: pointer;
        text-decoration: underline;
        margin-top: 5px;
        text-align: right;
    }

    .status {
        margin-top: 5px;
        font-weight: bold;
    }

    .status.pending {
        color: orange;
    }

    .status.approved {
        color: green;
    }

    .status.rejected {
        color: red;
    }

    .form-group {
        margin-bottom: 20px;
    }

    input[type="text"] {
        width: 100%;
        padding: 10px;
        border-radius: 8px;
        border: 1px solid #ccc;
    }
</style>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Показати діалог вибору файлу при кліку на контейнер або на ім'я файлу
    $('#dni-document-upload-container, #dni-document-filename').on('click', function(event) {
        event.preventDefault();
        event.stopPropagation();
        $('#dni_document_file').trigger('click');
    });

    <?php if ($user_type === 'autonomo'): ?>
        $('#recibo-document-upload-container, #recibo-document-filename').on('click', function(event) {
            event.preventDefault();
            event.stopPropagation();
            $('#recibo_document_file').trigger('click');
        });
        $('#actividad-document-upload-container, #actividad-document-filename').on('click', function(event) {
            event.preventDefault();
            event.stopPropagation();
            $('#actividad_document_file').trigger('click');
        });
    <?php elseif ($user_type === 'empresa'): ?>
        $('#cif-document-upload-container, #cif-document-filename').on('click', function(event) {
            event.preventDefault();
            event.stopPropagation();
            $('#cif_document_file').trigger('click');
        });
    <?php endif; ?>

    // Запобігаємо бульбашці подій при кліку на інпут файлу
    $('#dni_document_file, <?php if ($user_type === 'autonomo') echo '#recibo_document_file, #actividad_document_file'; elseif ($user_type === 'empresa') echo '#cif_document_file'; ?>').on('click', function(event) {
        event.stopPropagation();
    });

    // Відображення вибраного файлу та показ кнопки "Eliminar"
    $('#dni_document_file').on('change', function(event) {
        event.preventDefault();
        event.stopPropagation();
        handleFileSelect(this, '#dni-document-filename', '#dni-document-remove');
    });

    <?php if ($user_type === 'autonomo'): ?>
        $('#recibo_document_file').on('change', function(event) {
            event.preventDefault();
            event.stopPropagation();
            handleFileSelect(this, '#recibo-document-filename', '#recibo-document-remove');
        });
        $('#actividad_document_file').on('change', function(event) {
            event.preventDefault();
            event.stopPropagation();
            handleFileSelect(this, '#actividad-document-filename', '#actividad-document-remove');
        });
    <?php elseif ($user_type === 'empresa'): ?>
        $('#cif_document_file').on('change', function(event) {
            event.preventDefault();
            event.stopPropagation();
            handleFileSelect(this, '#cif-document-filename', '#cif-document-remove');
        });
    <?php endif; ?>

    function handleFileSelect(inputElement, filenameSelector, removeButtonSelector) {
        if (inputElement.files && inputElement.files[0]) {
            var fileName = inputElement.files[0].name;
            $(filenameSelector).text(fileName).show();
            $(removeButtonSelector).show();
        }
    }

    // Обробка видалення файлів
    $('.file-upload-remove').on('click', function(event) {
        event.preventDefault();
        event.stopPropagation();
        var fileType = $(this).data('file-type');

        if (confirm('¿Estás seguro de que deseas eliminar este archivo?')) {
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'remove_professional_doc',
                    file_type: fileType,
                    professional_docs_nonce: '<?php echo wp_create_nonce('save_professional_docs'); ?>'
                },
                success: function(response) {
                    if(response.success){
                        location.reload();
                    } else {
                        alert('Error al eliminar el archivo: ' + response.data);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Error al eliminar el archivo.');
                }
            });
        }
    });

    // Обробка відправки форми
    $('#professional-docs-form').on('submit', function(e) {
        e.preventDefault();

        var userType = '<?php echo esc_js($user_type); ?>';
        var isValid = true;
        var errorMessage = '';

        // Валідація даних (залишена закоментованою, якщо потрібно розкоментувати)
        /*
        if (userType === 'autonomo') {
            if (!$('#dni_document_file').val()) {
                isValid = false;
                errorMessage += 'Debe cargar una copia de DNI/NIE.\n';
            }
            if (!$('#recibo_document_file').val()) {
                isValid = false;
                errorMessage += 'Debe cargar un recibo de autónomos.\n';
            }
            if (!$('#actividad_document_file').val()) {
                isValid = false;
                errorMessage += 'Debe cargar un documento de actividad.\n';
            }
            if (!$('#nombre').val()) {
                isValid = false;
                errorMessage += 'Debe ingresar el Nombre.\n';
            }
            if (!$('#apellidos').val()) {
                isValid = false;
                errorMessage += 'Debe ingresar los Apellidos.\n';
            }
        }

        if (userType === 'empresa') {
            if (!$('#nombre_empresa').val()) {
                isValid = false;
                errorMessage += 'Debe ingresar el Nombre de la empresa.\n';
            }
            if (!$('#cif_number').val()) {
                isValid = false;
                errorMessage += 'Debe ingresar el CIF de la empresa.\n';
            }
            if (!$('#domicilio').val()) {
                isValid = false;
                errorMessage += 'Debe ingresar el Domicilio de la empresa.\n';
            }
            if (!$('#codigo_postal').val()) {
                isValid = false;
                errorMessage += 'Debe ingresar el Código Postal.\n';
            }
            if (!$('#ciudad').val()) {
                isValid = false;
                errorMessage += 'Debe ingresar la Ciudad de la empresa.\n';
            }
            if (!$('#region').val()) {
                isValid = false;
                errorMessage += 'Debe ingresar la Región.\n';
            }

            // Перевіряємо, чи вже існують файли
            var dniFileExists = $('#dni-document-filename').is(':visible');
            var cifFileExists = $('#cif-document-filename').is(':visible');

            if (!dniFileExists && !$('#dni_document_file').val()) {
                isValid = false;
                errorMessage += 'Debe cargar una copia de DNI/NIE.\n';
            }
            if (!cifFileExists && !$('#cif_document_file').val()) {
                isValid = false;
                errorMessage += 'Debe cargar el CIF de la empresa.\n';
            }
        }
        */

        if (!isValid) {
            alert(errorMessage);
            return;
        }

        var formData = new FormData(this);
        formData.append('action', 'save_professional_docs');
        formData.append('professional_docs_nonce', '<?php echo wp_create_nonce('save_professional_docs'); ?>');

        <?php if ($user_type === 'empresa'): ?>
            formData.append('nombre_empresa', $('#nombre_empresa').val());
            formData.append('cif_number', $('#cif_number').val());
            formData.append('domicilio', $('#domicilio').val());
            formData.append('codigo_postal', $('#codigo_postal').val()); // Додаємо нове поле
            formData.append('ciudad', $('#ciudad').val());
            formData.append('region', $('#region').val()); // Додаємо нове поле
        <?php elseif ($user_type === 'autonomo'): ?>
            formData.append('nombre', $('#nombre').val());
            formData.append('apellidos', $('#apellidos').val());
            formData.append('direccion_facturas', $('#direccion_facturas').val());
            formData.append('domicilio', $('#domicilio').val());
            formData.append('codigo_postal', $('#codigo_postal').val()); // Додаємо нове поле
            formData.append('ciudad', $('#ciudad').val());
            formData.append('region', $('#region').val()); // Додаємо нове поле
            formData.append('nif_number', $('#nif_number').val());
        <?php endif; ?>

        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                if(response.success){
                    $('#docs-response-message').html('<p class="success">Datos guardados correctamente.</p>');
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    $('#docs-response-message').html('<p class="error">Error al guardar los datos: ' + response.data + '</p>');
                }
            },
            error: function(xhr, status, error) {
                $('#docs-response-message').html('<p class="error">Error al guardar los datos.</p>');
            }
        });
    });
});
</script>
