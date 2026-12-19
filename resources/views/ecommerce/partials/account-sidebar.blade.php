<div class="bg-white rounded-xl shadow-sm p-4 sticky top-24">
    <div class="text-center mb-4">
        <div class="w-20 h-20 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full flex items-center justify-center mx-auto mb-2">
            <span class="text-2xl font-bold text-white">{{ substr($customer->name, 0, 2) }}</span>
        </div>
        <h3 class="font-semibold text-gray-800">{{ $customer->name }}</h3>
        <p class="text-sm text-gray-500">{{ $customer->email }}</p>
    </div>
    
    <div class="border-t pt-4">
        <a href="{{ storefront_route('account') }}" class="block py-2 {{ request()->routeIs(['ecommerce.account', 'storefront.account']) ? 'text-blue-600 font-medium' : 'text-gray-600 hover:text-blue-600' }}">
            <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
        </a>
        <a href="{{ storefront_route('orders') }}" class="block py-2 {{ request()->routeIs(['ecommerce.orders', 'storefront.orders']) ? 'text-blue-600 font-medium' : 'text-gray-600 hover:text-blue-600' }}">
            <i class="fas fa-shopping-bag mr-2"></i> My Orders
        </a>
        <a href="{{ storefront_route('measurements') }}" class="block py-2 {{ request()->routeIs(['ecommerce.measurements', 'storefront.measurements']) ? 'text-blue-600 font-medium' : 'text-gray-600 hover:text-blue-600' }}">
            <i class="fas fa-ruler-combined mr-2"></i> My Measurements
        </a>
        <a href="{{ storefront_route('profile') }}" class="block py-2 {{ request()->routeIs(['ecommerce.profile', 'storefront.profile']) ? 'text-blue-600 font-medium' : 'text-gray-600 hover:text-blue-600' }}">
            <i class="fas fa-user-edit mr-2"></i> Profile Settings
        </a>
        <form action="{{ storefront_route('logout') }}" method="POST" class="mt-2">
            @csrf
            <button type="submit" class="w-full text-left py-2 text-red-600 hover:text-red-700">
                <i class="fas fa-sign-out-alt mr-2"></i> Logout
            </button>
        </form>
    </div>
</div>