@extends('admin/layout/app')
@section('title', 'Students List')

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.4/css/dataTables.dataTables.min.css">
@endpush

@section('header')
    <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0">
        <div>
            <h2 class="text-xl font-bold">Students List</h2>
            <p class="text-xs text-slate-500">Click any student row or View button to inspect orders, payments, and status.
            </p>
        </div>
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.users.export', request()->only(['search', 'purchase_status'])) }}"
                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg transition-colors">
                Export Users
            </a>
            <div class="relative w-64">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" xmlns="http://www.w3.org/2000/svg"
                    width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <form method="GET" action="{{ route('admin.users.index') }}">
                    @if (request('purchase_status'))
                        <input type="hidden" name="purchase_status" value="{{ request('purchase_status') }}">
                    @endif
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Search name, email, phone..."
                        class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm outline-none focus:ring-2 focus:ring-indigo-500 transition-all"
                        onkeypress="if(event.key === 'Enter') this.form.submit()">
                </form>
            </div>
        </div>
    </header>
@endsection

@section('content')

    <div class="flex-1 overflow-y-auto p-8">
        <div class="max-w-7xl mx-auto">
            <div class="flex flex-wrap items-center gap-1.5 mb-4">
                @foreach (['' => 'All Customers', 'paid' => 'Paid Customers', 'unpaid' => 'Unpaid Customers'] as $value => $label)
                    @php
                        $isActive = request('purchase_status', '') === $value;
                        $url = route(
                            'admin.users.index',
                            array_filter([
                                'search' => request('search'),
                                'purchase_status' => $value !== '' ? $value : null,
                            ]),
                        );
                    @endphp
                    <a href="{{ $url }}"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $isActive ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <table id="users-table" data-url="{{ route('admin.users.data') }}" class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="text-xs font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-100 bg-slate-50/50">
                            <th class="px-6 py-4">Name</th>
                            <th class="px-6 py-4">Email</th>
                            <th class="px-6 py-4">Phone</th>
                            <th class="px-6 py-4">Orders</th>
                            <th class="px-6 py-4">Join Date</th>
                            <th class="px-6 py-4">Status</th>
                            {{-- <th class="px-6 py-4 text-right">Actions</th> --}}
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection

@push('script')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.4/js/dataTables.min.js"></script>
    <script>
        new DataTable('#users-table', {
            processing: true,
            serverSide: true,
            searching: false,
            pageLength: 20,
            lengthMenu: [10, 20, 50, 100],
            order: [
                [4, 'desc']
            ],
            ajax: {
                url: document.getElementById('users-table').dataset.url,
                data: function(data) {
                    data.user_search = @json(request('search'));
                    data.purchase_status = @json(request('purchase_status'));
                }
            },
            columns: [{
                    data: 'name',
                    name: 'name',
                    orderable: false
                },
                {
                    data: 'email',
                    name: 'users.email'
                },
                {
                    data: 'phone',
                    name: 'users.phone'
                },
                {
                    data: 'orders',
                    name: 'orders',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'created_at',
                    name: 'users.created_at'
                },
                {
                    data: 'status',
                    name: 'status',
                    orderable: false,
                    searchable: false
                }
            ],
            language: {
                emptyTable: 'No students found matching the selected filters.',
                zeroRecords: 'No students found matching the selected filters.'
            }
        });
    </script>
@endpush
