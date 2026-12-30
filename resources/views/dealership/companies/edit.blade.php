<div class="modal-dialog" role="document">
  <div class="modal-content">

    {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'companiesUpdate'], [$company->id]), 'method' => 'PUT', 'id' => 'company_edit_form' ]) !!}

    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title">@lang('dealership.edit_company')</h4>
    </div>

    <div class="modal-body">
      <div class="form-group">
        {!! Form::label('name', __('dealership.company_name') . ':*') !!}
        {!! Form::text('name', $company->name, ['class' => 'form-control', 'required', 'placeholder' => __('dealership.company_name')]) !!}
      </div>

      <div class="form-group">
        {!! Form::label('code', __('dealership.company_code') . ':') !!}
        {!! Form::text('code', $company->code, ['class' => 'form-control', 'placeholder' => 'e.g. UNI-01, SQR-02']) !!}
      </div>

      <div class="form-group">
        {!! Form::label('supplier_id', __('dealership.linked_supplier') . ':') !!}
        {!! Form::select('supplier_id', $suppliers, $company->supplier_id, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']) !!}
      </div>

      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            {!! Form::label('contact_person', __('dealership.contact_person') . ':') !!}
            {!! Form::text('contact_person', $company->contact_person, ['class' => 'form-control', 'placeholder' => 'Representative Name']) !!}
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            {!! Form::label('mobile', __('contact.mobile') . ':') !!}
            {!! Form::text('mobile', $company->mobile, ['class' => 'form-control', 'placeholder' => 'Phone / Mobile']) !!}
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            {!! Form::label('default_commission_percent', __('dealership.commission_percent') . ' (%):') !!}
            {!! Form::number('default_commission_percent', $company->default_commission_percent, ['class' => 'form-control', 'step' => '0.01', 'placeholder' => '0.00']) !!}
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            {!! Form::label('credit_limit', __('lang_v1.credit_limit') . ':') !!}
            {!! Form::number('credit_limit', $company->credit_limit, ['class' => 'form-control', 'step' => '0.01', 'placeholder' => '0.00']) !!}
          </div>
        </div>
      </div>

      <div class="form-group">
        {!! Form::label('address', __('business.address') . ':') !!}
        {!! Form::textarea('address', $company->address, ['class' => 'form-control', 'rows' => 2, 'placeholder' => 'Company Address']) !!}
      </div>

      <div class="form-group">
        <div class="checkbox">
          <label>
             {!! Form::checkbox('is_active', 1, $company->is_active, ['class' => 'input-icheck']) !!} <strong>Active Company</strong>
          </label>
        </div>
      </div>

    </div>

    <div class="modal-footer">
      <button type="submit" class="btn btn-primary">@lang('messages.update')</button>
      <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
    </div>

    {!! Form::close() !!}

  </div>
</div>
