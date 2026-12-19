    <!-- Customers Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="table-wrap">
            <table class="w-full">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-med">#</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer Name</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Phone</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-low">Email</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-low">City</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider col-med">Orders</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($customers as $index => $customer)
                    <tr class="hover:bg-gray-50 transition-colors duration-200">
                        <td class="px-6 py-4 text-sm text-gray-500 col-med">
                            {{ $customers->firstItem() + $index }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                    <span class="text-xs font-bold text-white">{{ substr($customer->name, 0, 2) }}</span>
                                </div>
                                <span class="font-medium text-gray-800"><a href="{{ route('customers.workspace', $customer) }}" class="hover:text-amber-700 hover:underline">{{ $customer->name }}</a></span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 cell-nowrap">
                            <i class="fas fa-phone-alt text-gray-400 mr-1 text-xs"></i>
                            {{ $customer->phone ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 col-low cell-truncate">
                            @if($customer->email)
                                <i class="fas fa-envelope text-gray-400 mr-1 text-xs"></i>
                                {{ $customer->email }}
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 col-low">
                            <i class="fas fa-city text-gray-400 mr-1 text-xs"></i>
                            {{ $customer->city ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-center col-med">
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                {{ $customer->orders_count ?? 0 }} Orders
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($customer->is_active)
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle mr-1 text-xs"></i> Active
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    <i class="fas fa-times-circle mr-1 text-xs"></i> Inactive
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('customers.workspace', $customer) }}" 
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#141418] text-amber-400 text-[11px] font-extrabold hover:bg-gray-900 transition-colors" 
                                   title="Customer Page kholen">
                                    <i class="fas fa-id-card"></i><span class="hidden xl:inline">Customer Page</span>
                                </a>
                                <a href="{{ route('customers.workspace', ['customer' => $customer, 'edit' => 1]) }}" 
                                   class="text-yellow-600 hover:text-yellow-800 transition-colors" 
                                   title="Edit on Customer Page">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @if(($customer->orders_count ?? 0) == 0)
                                <form action="{{ route('customers.destroy', $customer) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="text-red-600 hover:text-red-800 transition-colors" 
                                            title="Delete Customer"
                                            onclick="return confirm('Are you sure you want to delete {{ $customer->name }}?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-users text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">No customers found</p>
                                <p class="text-sm text-gray-400 mt-1">Click "Add Customer" to create your first customer</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Pagination -->
    <div class="mt-4">
        {{ $customers->links() }}
    </div>
