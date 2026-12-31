@extends('layouts.app')
@section('title', __('dealership.claims_management'))

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('dealership.claims_management')
        <small class="tw-text-sm md:tw-text-base tw-text-gray-700 tw-font-semibold">Damage, Expiry, Breakage & Company Return Claims</small>
    </h1>
</section>

<section class="content">
    @component('components.widget', ['class' => 'box-primary', 'title' => __('dealership.claims')])
        @slot('tool')
            <div class="box-tools">
                <a class="btn btn-block btn-primary" href="{{ action([\App\Http\Controllers\DealershipController::class, 'claimsCreate']) }}">
                    <i class="fa fa-plus"></i> @lang('dealership.add_claim')
                </a>
            </div>
        @endslot

        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="dealership_claims_table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Claim No</th>
                        <th>Company</th>
                        <th>Claim Type</th>
                        <th>Customer / Retailer</th>
                        <th>DSR Name</th>
                        <th>Total Claim Amount</th>
                        <th>Settled Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    @endcomponent
</section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function(){
        var claims_table = $('#dealership_claims_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{action([\App\Http\Controllers\DealershipController::class, 'claimsIndex'])}}',
            columnDefs: [
                {
                    targets: [7, 8],
                    orderable: false,
                    searchable: false,
                },
            ],
            columns: [
                { data: 'claim_no', name: 'dealership_claims.claim_no' },
                { data: 'company_name', name: 'c.name' },
                { data: 'claim_type', name: 'dealership_claims.claim_type' },
                { data: 'customer_name', name: 'con.name' },
                { data: 'dsr_name', name: 'dsr_name' },
                { data: 'total_claim_amount', name: 'dealership_claims.total_claim_amount' },
                { data: 'settled_amount', name: 'dealership_claims.settled_amount' },
                { data: 'status', name: 'dealership_claims.status' },
                { data: 'action', name: 'action' }
            ]
        });

        $(document).on('click', 'button.update_claim_status', function(){
            var id = $(this).data('id');
            var status = $(this).data('status');
            swal({
                title: "Confirm Settlement",
                text: "Are you sure you want to mark this claim as Settled by Company?",
                icon: "info",
                buttons: true,
            }).then((willSettle) => {
                if (willSettle) {
                    $.ajax({
                        method: "POST",
                        url: "{{ url('/dealership/claims/status') }}/" + id,
                        data: {
                            _token: "{{ csrf_token() }}",
                            status: status
                        },
                        dataType: "json",
                        success: function(result){
                            if(result.success === true){
                                toastr.success(result.msg);
                                claims_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        },
                        error: function() {
                            toastr.error("Failed to update claim status.");
                        }
                    });
                }
            });
        });

        $(document).on('click', 'button.delete_claim_btn', function(){
            var href = $(this).data('href');
            swal({
                title: (typeof LANG !== 'undefined' && LANG.sure) ? LANG.sure : "Are you sure?",
                text: "Delete this pending claim?",
                icon: "warning",
                buttons: true,
                dangerMode: true,
            }).then((willDelete) => {
                if (willDelete) {
                    $.ajax({
                        method: "DELETE",
                        url: href,
                        data: { _token: "{{ csrf_token() }}" },
                        dataType: "json",
                        success: function(result){
                            if(result.success === true){
                                toastr.success(result.msg);
                                claims_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        },
                        error: function(xhr) {
                            var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : "Failed to delete claim.";
                            toastr.error(msg);
                        }
                    });
                }
            });
        });
    });
</script>
@endsection
