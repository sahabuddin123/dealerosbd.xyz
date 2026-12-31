<div class="pos-tab-content">
    <div class="row">
    	<div class="col-xs-4">
            <div class="form-group">
            	{!! Form::label('APP_NAME', __('superadmin::lang.app_name') . ':') !!}
            	{!! Form::text('APP_NAME', $default_values['APP_NAME'], ['class' => 'form-control','placeholder' => __('superadmin::lang.app_name')]); !!}
            </div>
        </div>
        <div class="col-xs-4">
            <div class="form-group">
            	{!! Form::label('APP_TITLE', __('superadmin::lang.app_title') . ':') !!}
            	{!! Form::text('APP_TITLE', $default_values['APP_TITLE'], ['class' => 'form-control','placeholder' => __('superadmin::lang.app_title')]); !!}
            </div>
        </div>
        <div class="col-xs-4">
            <div class="form-group">
            	{!! Form::label('APP_LOCALE', __('superadmin::lang.app_default_language') . ':') !!}
            	{!! Form::select('APP_LOCALE', $languages, $default_values['APP_LOCALE'], ['class' => 'form-control']); !!}
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-xs-6">
            <div class="form-group">
                <label>
                {!! Form::checkbox('ALLOW_REGISTRATION', 1,!empty($default_values["ALLOW_REGISTRATION"]), 
                [ 'class' => 'input-icheck']); !!}
                @lang('superadmin::lang.allow_registration')
                </label>
            </div>
        </div>
        <div class="col-xs-6">
            <div class="form-group">
                <label>
                {!! Form::checkbox('superadmin_enable_register_tc', 1,!empty($settings["superadmin_enable_register_tc"]), 
                [ 'class' => 'input-icheck']); !!}
                @lang('superadmin::lang.enable_register_tc')
                </label>
            </div>
        </div>
        <div class="clearfix"></div>
        <div class="col-xs-12">
            <div class="form-group">
                {!! Form::label('superadmin_register_tc', __('superadmin::lang.register_tc') .":") !!}

                {!! Form::textarea('superadmin_register_tc', !empty($settings['superadmin_register_tc']) ? $settings['superadmin_register_tc'] : '', ['class' => 'form-control']) !!}
            </div>
        </div>
        <div class="clearfix"></div>
        <div class="col-xs-4">
            <div class="form-group">
                {!! Form::label('GOOGLE_MAP_API_KEY', __('superadmin::lang.google_map_api_key') . ':') !!}
                {!! Form::text('GOOGLE_MAP_API_KEY', $default_values['GOOGLE_MAP_API_KEY'], ['class' => 'form-control','placeholder' => __('superadmin::lang.google_map_api_key')]); !!}
            </div>
        </div>
    </div>

    <hr>
    <div class="row">
        <div class="col-xs-12">
            <h4 style="margin-top: 0; font-weight: 700;">
                <i class="fas fa-shield-alt text-primary"></i> Cloudflare Turnstile (CAPTCHA) Security
                @if(!empty($turnstile_settings['enabled']) && !empty($turnstile_settings['site_key']) && !empty($turnstile_settings['has_secret']))
                    <span class="label label-success" style="margin-left: 8px; font-size: 11px;">Active</span>
                @elseif(!empty($turnstile_settings['enabled']))
                    <span class="label label-warning" style="margin-left: 8px; font-size: 11px;">Keys Required</span>
                @else
                    <span class="label label-default" style="margin-left: 8px; font-size: 11px;">Disabled</span>
                @endif
            </h4>
            <p class="help-block" style="margin-top: 0;">
                Configure your Cloudflare Turnstile <strong>Site Key</strong> and <strong>Secret Key</strong> once here. Settings are saved permanently in the database (Secret Key is encrypted) and automatically protect <strong>Login</strong>, <strong>Password Reset</strong>, and <strong>Registration</strong>.
            </p>
        </div>
        <div class="col-xs-12">
            <div class="form-group">
                <label>
                    {!! Form::checkbox('enable_cloudflare_turnstile', 1, !empty($turnstile_settings['enabled']), ['class' => 'input-icheck']) !!}
                    <strong>Enable Cloudflare Turnstile CAPTCHA</strong>
                </label>
            </div>
        </div>
        <div class="col-xs-12 col-sm-6">
            <div class="form-group">
                {!! Form::label('cloudflare_turnstile_site_key', 'Cloudflare Turnstile Site Key:') !!}
                {!! Form::text('cloudflare_turnstile_site_key', $turnstile_settings['site_key'] ?? '', [
                    'class' => 'form-control',
                    'placeholder' => 'e.g. 0x4AAAAAAA...',
                    'autocomplete' => 'off',
                ]) !!}
            </div>
        </div>
        <div class="col-xs-12 col-sm-6">
            <div class="form-group">
                {!! Form::label('cloudflare_turnstile_secret_key', 'Cloudflare Turnstile Secret Key:') !!}
                <input type="password"
                    name="cloudflare_turnstile_secret_key"
                    id="cloudflare_turnstile_secret_key"
                    class="form-control"
                    value=""
                    autocomplete="new-password"
                    placeholder="{{ !empty($turnstile_settings['has_secret']) ? '•••••••• (Saved — leave blank to keep existing)' : 'Enter Cloudflare Turnstile Secret Key' }}">
                @if(!empty($turnstile_settings['has_secret']))
                    <label style="margin-top: 5px; font-weight: normal; font-size: 12px; color: #b91c1c;">
                        <input type="checkbox" name="clear_cloudflare_turnstile_secret_key" value="1"> Clear saved Secret Key
                    </label>
                @endif
            </div>
        </div>
    </div>
</div>