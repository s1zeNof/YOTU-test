<?php
// Реєстрація шорткоду для фінальної сторінки реєстрації з слайдерами
function yotu_final_step_shortcode() {
    ob_start();
    
    // Отримуємо поточного користувача
    $current_user = wp_get_current_user();
    $user_name = !empty($current_user->first_name) ? esc_html($current_user->first_name) : 'Amigo';
    ?>
    <div id="final-slider" class="registration-container" style="text-align: center;">
        <h2 id="greeting-title">Felicidades, <?php echo $user_name; ?>!</h2>
        <div class="slider-content-final">
            <!-- Слайд 1 -->
            <div class="slide" id="slide-1">
                <img src="<?php echo home_url('/wp-content/uploads/2024/08/Community-1.png'); ?>" alt="Equipo de especialistas" class="equipo_img">
                <p>Ahora eres parte de un gran equipo de especialistas</p>
            </div>
            <!-- Слайд 2 -->
            <div class="slide" id="slide-2" style="display: none;">
                <img src="<?php echo home_url('/wp-content/uploads/2024/08/Data-report-1.png'); ?>" alt="Conecta con tus compañeros" class="dataReport_img">
                <p>En YOTU no hay sobrepagos adicionales. Solo pagas por los datos del cliente</p>
            </div>
            <!-- Слайд 3 -->
            <div class="slide" id="slide-3" style="display: none;">
                <img src="<?php echo home_url('/wp-content/uploads/2024/08/MacBook-Pro-16.png'); ?>" alt="Empieza tu jornada" class="macBook_img">
                <p>Cada día publicamos alrededor de 5000 anuncios de empleo</p>
            </div>
        </div>
        <button type="button" class="submit-button2" id="continue-button2">Continuar</button>
        <div class="pagination-final">
            <span class="dot active" data-step="1"></span>
            <span class="dot" data-step="2"></span>
            <span class="dot" data-step="3"></span>
        </div>
    </div>

    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Відстеження поточного слайду
        var currentSlide = 1;

        // Функція для переходу між слайдами
        function showSlide(slideNumber) {
            $('.slide').hide(); // Ховаємо всі слайди
            $('#slide-' + slideNumber).show(); // Показуємо обраний слайд

            // Оновлення пагінації
            $('.dot').removeClass('active');
            $('.dot[data-step="' + slideNumber + '"]').addClass('active');

            // Оновлення поточного слайду
            currentSlide = slideNumber;
        }

        // Обробка натискання кнопки "Continuar"
        $('#continue-button2').on('click', function() {
            if (currentSlide < 3) {
                currentSlide++;
                showSlide(currentSlide);
            } else {
                // Після третього слайду перенаправляємо на сторінку із детальною реєстрацією/опитуванням
                window.location.href = '/yotu/verification'; // Замість 'verification' вкажіть правильний URL сторінки із деталями реєстрації або опитування
            }
        });

        // Показуємо перший слайд при завантаженні сторінки
        showSlide(1);
    });
    </script>
    <style>
    
    .slider-content-final .slide {
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    
    .slider-content-final .slide p {
        font-size: 32px;
        font-weight: 400;
        line-height: 38.73px;
        color: #707070;
        
        padding: 32px 0px;
        
    }
    
    .slider-content-final #slide-1 p {
        width: 75%;
    }
    
    .slider-content-final #slide-2 p {
        width: 100%;
    }
    
    #final-slider .submit-button2 {
        background: #78B55A;
        color: #FFFFFF;
        font-size: 18px;
        font-weight: 600;
        line-height: 21.78px;
        
        border: none;
        border-radius: 68px;
        max-width: 591px;
        width: -webkit-fill-available;
        padding: 16px 16px;
    }
    
    #final-slider {
        align-items: center;
        width: 846px;
        border-radius: 32px;
    }
    
    #final-slider h2 {
        color: #78B55A;
        font-size: 32px;
        font-weight: 600;
        line-height: 38.72px;
    }
    
    .pagination-final {
        display: flex;
        justify-content: space-between;
        margin: 20px auto;
    }
    
        .pagination-final .dot {
            height: 24px;
            width: 24px;
            margin: 0 5px;
            background-color: #bbb;
            border-radius: 50%;
            display: inline-block;
            cursor: pointer;
        }
        .pagination-final .dot.active {
            background-color: #CE63CC;
        }
    </style>
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_final_step', 'yotu_final_step_shortcode');
?>
