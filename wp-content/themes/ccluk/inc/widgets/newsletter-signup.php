<?php

/**
 * Newsletter signup widget.
 *
 * Outputs a newsletter signup form embed in any widget area. The form HTML and
 * the privacy policy page are set once, site-wide, in the Customizer
 * (Appearance > Customise > Newsletter), so editors only set the title, intro
 * text and privacy link text per widget.
 *
 * @package CCL UK Theme
 */

class CCLUK_Newsletter_Signup extends WP_Widget
{

    const FORM_SETTING    = 'ccluk_newsletter_signup_form';
    const PRIVACY_SETTING = 'ccluk_newsletter_privacy_page';

    public function __construct()
    {
        parent::__construct(
            'ccluk-newsletter-signup',
            esc_html__('Newsletter Signup', 'ccluk'),
            array(
                'description' => esc_html__('Shows the newsletter signup form set in the Customizer.', 'ccluk'),
            )
        );
    }

    /**
     * Tags and attributes allowed in the signup form embed.
     *
     * wp_kses_post() strips form elements, so extend it with what a typical
     * mailing list embed (Mailchimp, MailerLite etc.) needs. Scripts are not
     * allowed.
     */
    public static function allowed_form_html()
    {
        $allowed = wp_kses_allowed_html('post');

        $common = array(
            'id'    => true,
            'class' => true,
            'name'  => true,
            'style' => true,
        );

        $allowed['form'] = $common + array(
            'action'       => true,
            'method'       => true,
            'target'       => true,
            'novalidate'   => true,
            'accept-charset' => true,
        );
        $allowed['input'] = $common + array(
            'type'         => true,
            'value'        => true,
            'placeholder'  => true,
            'required'     => true,
            'autocomplete' => true,
            'tabindex'     => true,
            'aria-label'   => true,
            'aria-hidden'  => true,
            'checked'      => true,
        );
        $allowed['button'] = $common + array(
            'type'  => true,
            'value' => true,
        );
        $allowed['label'] = $common + array(
            'for' => true,
        );
        $allowed['select'] = $common + array(
            'required' => true,
        );
        $allowed['option'] = array(
            'value'    => true,
            'selected' => true,
        );

        return $allowed;
    }

    /**
     * Sanitise the form embed when it is saved in the Customizer.
     */
    public static function sanitize_form_html($html)
    {
        return wp_kses($html, self::allowed_form_html());
    }

    /**
     * Front end output.
     */
    public function widget($args, $instance)
    {
        $signup_form  = get_theme_mod(self::FORM_SETTING, '');
        $privacy_page = absint(get_theme_mod(self::PRIVACY_SETTING, 0));

        if ('' === trim($signup_form)) {
            return;
        }

        $title   = isset($instance['title']) ? $instance['title'] : '';
        $text    = isset($instance['text']) ? $instance['text'] : '';
        $privacy = isset($instance['privacy']) ? $instance['privacy'] : '';

        /** This filter is documented in wp-includes/widgets/class-wp-widget-pages.php */
        $title = apply_filters('widget_title', $title, $instance, $this->id_base);

        echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput -- markup from register_sidebar().

        if ('' !== $title) {
            echo $args['before_title'] . esc_html($title) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput -- wrappers from register_sidebar().
        }

        echo '<div class="textwidget">';

        if ('' !== $text) {
            echo wp_kses_post(wpautop($text));
        }

        // Sanitised on save, and again here in case it was saved before that was in place.
        echo self::sanitize_form_html($signup_form); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised with wp_kses().

        if ($privacy_page && '' !== $privacy) : ?>
            <p class="privacy-policy">
                <a href="<?php echo esc_url(get_permalink($privacy_page)); ?>"><?php echo esc_html($privacy); ?></a>
            </p>
        <?php endif;

        echo '</div>';

        echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput -- markup from register_sidebar().
    }

    /**
     * Admin form.
     */
    public function form($instance)
    {
        $title   = isset($instance['title']) ? $instance['title'] : '';
        $text    = isset($instance['text']) ? $instance['text'] : '';
        $privacy = isset($instance['privacy']) ? $instance['privacy'] : '';
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php esc_html_e('Title:', 'ccluk'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('text')); ?>"><?php esc_html_e('Text:', 'ccluk'); ?></label>
            <textarea class="widefat" id="<?php echo esc_attr($this->get_field_id('text')); ?>" name="<?php echo esc_attr($this->get_field_name('text')); ?>" cols="30" rows="10"><?php echo esc_textarea($text); ?></textarea>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('privacy')); ?>"><?php esc_html_e('Privacy notice:', 'ccluk'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('privacy')); ?>" name="<?php echo esc_attr($this->get_field_name('privacy')); ?>" type="text" value="<?php echo esc_attr($privacy); ?>">
        </p>
        <?php if ('' === trim(get_theme_mod(self::FORM_SETTING, ''))) : ?>
            <p class="warning">
                <?php esc_html_e('This widget will not show until you set the signup form in Appearance > Customise > Newsletter.', 'ccluk'); ?>
            </p>
        <?php endif;
    }

    /**
     * Sanitise widget settings on save.
     */
    public function update($new_instance, $old_instance)
    {
        return array(
            'title'   => isset($new_instance['title']) ? sanitize_text_field($new_instance['title']) : '',
            'text'    => isset($new_instance['text']) ? wp_kses_post($new_instance['text']) : '',
            'privacy' => isset($new_instance['privacy']) ? sanitize_text_field($new_instance['privacy']) : '',
        );
    }
}

add_action('widgets_init', function () {
    register_widget('CCLUK_Newsletter_Signup');
});

/**
 * Register the site-wide settings the widget (and the homepage newsletter
 * section) read. These were previously read but never registered, so there was
 * no way to set them and the widget never displayed.
 */
add_action('customize_register', function ($wp_customize) {

    $wp_customize->add_section('ccluk_newsletter', array(
        'title'    => esc_html__('Newsletter', 'ccluk'),
        'priority' => 160,
    ));

    $wp_customize->add_setting(CCLUK_Newsletter_Signup::FORM_SETTING, array(
        'default'           => '',
        'capability'        => 'edit_theme_options',
        'sanitize_callback' => array('CCLUK_Newsletter_Signup', 'sanitize_form_html'),
    ));

    $wp_customize->add_control(CCLUK_Newsletter_Signup::FORM_SETTING, array(
        'label'       => esc_html__('Signup form HTML', 'ccluk'),
        'description' => esc_html__('Paste in the embed code from your mailing list provider. Scripts are removed.', 'ccluk'),
        'section'     => 'ccluk_newsletter',
        'type'        => 'textarea',
    ));

    $wp_customize->add_setting(CCLUK_Newsletter_Signup::PRIVACY_SETTING, array(
        'default'           => 0,
        'capability'        => 'edit_theme_options',
        'sanitize_callback' => 'absint',
    ));

    $wp_customize->add_control(CCLUK_Newsletter_Signup::PRIVACY_SETTING, array(
        'label'   => esc_html__('Privacy policy page', 'ccluk'),
        'section' => 'ccluk_newsletter',
        'type'    => 'dropdown-pages',
    ));
});
