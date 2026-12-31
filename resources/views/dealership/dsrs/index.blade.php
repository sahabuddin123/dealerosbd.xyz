@extends('layouts.app')
@section('title', __('dealership.dsr_management'))

@section('content')
    <section class="content-header">
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('dealership.dsr_management')
            <small class="tw-text-sm md:tw-text-base tw-text-gray-700 tw-font-semibold">Manage DSR / Field Representatives, Routes, Targets & Commissions</small>
        </h1>
    </section>

    <section class="content">
        @component('components.widget', ['class' => 'box-primary', 'title' => __('dealership.dsr')])
            @slot('tool')
                <div class="box-tools" style="display: flex; gap: 8px;">
                    <button type="button" class="btn btn-success btn-convert-customers-dsrs" 
                        title="Convert all current Customer accounts into DSR Representatives (except Walk-in Customer)">
                        <i class="fa fa-users-cog"></i> Convert All Customers to DSRs
                    </button>
                    <button type="button" class="btn btn-primary btn-modal" 
                        data-href="{{action([\App\Http\Controllers\DealershipController::class, 'dsrsCreate'])}}" 
                        data-container=".dsr_modal">
                        <i class="fa fa-plus"></i> @lang('messages.add')
                    </button>
                </div>
            @endslot

            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="dsrs_table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Contact / Mobile</th>
                            <th>Commission %</th>
                            <th>Monthly Target</th>
                            <th class="text-right">Total Sales</th>
                            <th class="text-right">Due</th>
                            <th>Assigned Routes / Beats</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        @endcomponent

        <div class="modal fade dsr_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
    </section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function(){
        var dsrs_table = $('#dsrs_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{action([\App\Http\Controllers\DealershipController::class, 'dsrsIndex'])}}',
            columnDefs: [
                {
                    targets: [5, 6, 8, 9],
                    orderable: false,
                    searchable: false,
                },
            ],
            columns: [
                { data: 'full_name', name: 'full_name' },
                { data: 'username', name: 'username' },
                { data: 'contact_number', name: 'contact_number' },
                { data: 'cmmsn_percent', name: 'cmmsn_percent' },
                { data: 'dsr_target', name: 'dsr_target' },
                { data: 'total_sales', name: 'total_sales', className: 'text-right', searchable: false },
                { data: 'total_due', name: 'total_due', className: 'text-right', searchable: false },
                { data: 'assigned_routes', name: 'assigned_routes' },
                { data: 'status', name: 'status' },
                { data: 'action', name: 'action' }
            ],
            fnDrawCallback: function(oSettings) {
                __currency_convert_recursively($('#dsrs_table'));
            }
        });

        $(document).on('click', '.btn-convert-customers-dsrs', function(e){
            e.preventDefault();
            var btn = $(this);

            swal({
                title: "Convert All Customers to DSRs?",
                text: "This will automatically convert all registered customer accounts (except Walk-in Customer) into DSR Field Representatives with their phone numbers, names and routes.",
                icon: "info",
                buttons: {
                    cancel: true,
                    confirm: {
                        text: "Yes, Convert Now!",
                        value: true,
                        visible: true,
                        className: "btn btn-primary",
                        closeModal: false
                    }
                },
                dangerMode: false,
            }).then((willConvert) => {
                if (willConvert) {
                    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Converting...');
                    $.ajax({
                        method: 'POST',
                        url: '{{action([\App\Http\Controllers\DealershipController::class, "dsrsConvertCustomers"])}}',
                        dataType: 'json',
                        data: {
                            _token: '{{csrf_token()}}'
                        },
                        success: function(result){
                            btn.prop('disabled', false).html('<i class="fa fa-users-cog"></i> Convert All Customers to DSRs');
                            if(result.success === true){
                                swal("Success!", result.msg, "success");
                                dsrs_table.ajax.reload();
                            } else {
                                swal("Error!", result.msg, "error");
                            }
                        },
                        error: function(xhr){
                            btn.prop('disabled', false).html('<i class="fa fa-users-cog"></i> Convert All Customers to DSRs');
                            swal("Error!", "Failed to convert customers to DSRs.", "error");
                        }
                    });
                }
            });
        });

        $(document).on('submit', 'form#dsr_add_form, form#dsr_edit_form', function(e){
            e.preventDefault();
            var data = $(this).serialize();
            $.ajax({
                method: $(this).attr('method'),
                url: $(this).attr('action'),
                dataType: 'json',
                data: data,
                success: function(result){
                    if(result.success === true){
                        $('div.dsr_modal').modal('hide');
                        toastr.success(result.msg);
                        dsrs_table.ajax.reload();
                    } else {
                        toastr.error(result.msg);
                    }
                }
            });
        });

        $(document).on('click', 'button.delete_dsr_button', function(){
            swal({
                title: LANG.sure,
                text: LANG.confirm_delete_model,
                icon: "warning",
                buttons: true,
                dangerMode: true,
            }).then((willDelete) => {
                if (willDelete) {
                    var href = $(this).data('href');
                    $.ajax({
                        method: "DELETE",
                        url: href,
                        dataType: "json",
                        success: function(result){
                            if(result.success === true){
                                toastr.success(result.msg);
                                dsrs_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                }
            });
        });
    });
</script>
@endsection
