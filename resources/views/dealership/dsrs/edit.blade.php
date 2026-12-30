<div class="modal-dialog modal-lg" role="document">
  <div class="modal-content">

    {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'dsrsUpdate'], [$dsr->id]), 'method' => 'PUT', 'id' => 'dsr_edit_form' ]) !!}

    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title">@lang('dealership.edit_dsr')</h4>
    </div>

    <div class="modal-body">
      <div class="row">
        <div class="col-md-4">
          <div class="form-group">
            {!! Form::label('surname', 'Prefix / Title:') !!}
            {!! Form::text('surname', $dsr->surname, ['class' => 'form-control', 'placeholder' => 'Mr / Ms']) !!}
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-group">
            {!! Form::label('first_name', 'First Name:*') !!}
            {!! Form::text('first_name', $dsr->first_name, ['class' => 'form-control', 'required', 'placeholder' => 'First Name']) !!}
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-group">
            {!! Form::label('last_name', 'Last Name:') !!}
            {!! Form::text('last_name', $dsr->last_name, ['class' => 'form-control', 'placeholder' => 'Last Name']) !!}
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            {!! Form::label('contact_number', 'Mobile / Phone Number:*') !!}
            {!! Form::text('contact_number', $dsr->contact_number, ['class' => 'form-control', 'required', 'placeholder' => '017XXXXXXXX']) !!}
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            {!! Form::label('email', 'Email Address:') !!}
            {!! Form::email('email', $dsr->email, ['class' => 'form-control', 'placeholder' => 'dsr@example.com']) !!}
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            {!! Form::label('cmmsn_percent', 'Sales Commission (%):') !!}
            {!! Form::number('cmmsn_percent', $dsr->cmmsn_percent, ['class' => 'form-control', 'step' => '0.01', 'placeholder' => '0.00']) !!}
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            {!! Form::label('dsr_target', 'Monthly Target Amount:') !!}
            {!! Form::number('dsr_target', $dsr->dsr_target, ['class' => 'form-control', 'step' => '0.01', 'placeholder' => 'e.g. 500000']) !!}
          </div>
        </div>
      </div>

      <div class="form-group">
        {!! Form::label('assigned_company_ids', 'Assigned Companies:') !!}
        {!! Form::select('assigned_company_ids[]', $companies, $assigned_companies, ['class' => 'form-control select2', 'multiple', 'style' => 'width: 100%;']) !!}
      </div>

      <div class="form-group">
        {!! Form::label('assigned_routes', 'Assigned Routes / Markets / Beats:') !!}
        {!! Form::text('assigned_routes', $dsr->assigned_routes, ['class' => 'form-control', 'placeholder' => 'e.g. Station Road, Bazar Area, North Market']) !!}
      </div>

      <div class="row">
        <div class="col-md-12">
          <div class="form-group">
            {!! Form::label('password', 'Update Password (Leave blank to keep current):') !!}
            {!! Form::password('password', ['class' => 'form-control', 'placeholder' => 'New Password']) !!}
          </div>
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
