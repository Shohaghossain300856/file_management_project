<ul class="menu-inner py-1">
    <li class="menu-item {{ Route::currentRouteNamed('dashboard') ? 'active' : '' }}">
        <a href="{{ route('dashboard') }}" class="menu-link">
            <i class="menu-icon tf-icons ti ti-smart-home"></i>
            <div data-i18n="Dashboard" >Home</div>
        </a>
    </li> 

     <li class="menu-item {{ Route::currentRouteNamed('mydrive') ? 'active' : '' }}">
        <a href="{{ route('mydrive') }}" class="menu-link">
           <i class="menu-icon tf-icons ti ti-brand-google-drive"></i>
            <div data-i18n="My Drive" >My Drive</div>
        </a>
    </li>

    <li class="menu-item">
        <a href="#" class="menu-link">
          <i class="menu-icon tf-icons ti ti-device-desktop"></i>
            <div >Computers</div>
        </a>
    </li>

    <li class="menu-item {{ Route::currentRouteNamed('shared_with_me') ? 'active' : '' }}">
        <a href="{{route('shared_with_me')}}" class="menu-link">
            <i class="menu-icon tf-icons ti ti-users"></i>
            <div >Shared with me</div>
        </a>
    </li>

    <li class="menu-item">
        <a href="#" class="menu-link">
            <i class="menu-icon tf-icons ti ti-clock"></i>
            <div >Recent</div>
        </a>
    </li>

    <li class="menu-item">
        <a href="#" class="menu-link">
            <i class="menu-icon tf-icons ti ti-star"></i>
            <div >Starred</div>
        </a>
    </li>
    
    <li class="menu-item {{ Route::currentRouteNamed('trash') ? 'active' : '' }}">
        <a href="{{route('trash')}}" class="menu-link">
          <i class="menu-icon tf-icons ti ti-trash"></i>
            <div >Trash</div>
        </a>
    </li>

    @canany(['user-index','user-create','user-edit','user-delete'])
    <li class="menu-item {{ Route::currentRouteNamed('user.index') || Route::currentRouteNamed('user.create') || Route::currentRouteNamed('user.edit') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon tf-icons ti ti-users"></i>
            <div data-i18n="User" > User</div>
        </a>
        <ul class="menu-sub">
            @can('user-create')
                <li class="menu-item {{ Route::currentRouteNamed('user.create') ? 'active' : '' }}">
                    <a href="{{ route('user.create') }}" class="menu-link">
                        <div data-i18n="Add New" >Add New</div>
                    </a>
                </li>
            @endcan
            @canany(['user-index', 'user-edit', 'user-delete'])
                <li class="menu-item {{ Route::currentRouteNamed('user.index') || Route::currentRouteNamed('user.edit') ? 'active' : '' }}">
                    <a href="{{ route('user.index') }}" class="menu-link">
                        <div data-i18n="User list" >User List</div>
                    </a>
                </li>
            @endcan
        </ul>
    </li>
    @endcanany

    @canany(['setting-index','setting-create','setting-edit','setting-delete'])
    <li class="menu-item {{ Request::is('backend/setting/*') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon tf-icons ti ti-settings"></i>
            <div data-i18n="User" >Basic Setting</div>
        </a>
        <ul class="menu-sub">
            @canany(['setting-create','setting-index', 'setting-edit', 'setting-delete'])
                <li class="menu-item {{ Request::segment(3) == 'web_setting' ? 'active' : '' }}">
                    <a href="{{ route('setting.index', 'web_setting') }}" class="menu-link">
                        <div data-i18n="Setting list" >Web Setting</div>
                    </a>
                </li>
                <li class="menu-item {{ Request::segment(3) == 'logo_setting' ? 'active' : '' }}">
                    <a href="{{ route('setting.index', 'logo_setting') }}" class="menu-link">
                        <div data-i18n="Setting list" >Logo Setting</div>
                    </a>
                </li>
            @endcan
        </ul>
    </li>
    @endcanany

    @canany(['permission-index','permission-create','permission-edit','permission-delete','role-index','role-create','role-edit','role-delete'])
    <li class="menu-item {{ Route::currentRouteNamed('permission.index') || Route::currentRouteNamed('permission.create') || Route::currentRouteNamed('permission.edit') || Route::currentRouteNamed('role.index') || Route::currentRouteNamed('role.create') || Route::currentRouteNamed('role.edit') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon tf-icons ti ti-lock"></i>
            <div data-i18n="Confidential" >Confidential</div>
        </a>
        <ul class="menu-sub">
            @canany(['role-index','role-create','role-edit','role-delete'])
                <li class="menu-item {{ Route::currentRouteNamed('role.index') || Route::currentRouteNamed('role.create') || Route::currentRouteNamed('role.edit') ? 'active' : '' }}">
                    <a href="{{ route('role.index') }}" class="menu-link">
                        <div data-i18n="Role" >Role</div>
                    </a>
                </li>
            @endcan
            @canany(['permission-index','permission-create','permission-edit','permission-delete'])
                <li class="menu-item {{ Route::currentRouteNamed('permission.index') || Route::currentRouteNamed('permission.create') || Route::currentRouteNamed('permission.edit') ? 'active' : '' }}">
                    <a href="{{ route('permission.index') }}" class="menu-link">
                        <div data-i18n="Permission" >Permission</div>
                    </a>
                </li>
            @endcanany
        </ul>
    </li>
    @endcanany 

    <li class="menu-item mt-auto">
        <a href="{{ route('logout') }}" class="menu-link text-danger" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <i class="menu-icon tf-icons ti ti-logout"></i>
            <div >Logout</div>
        </a>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
            @csrf
        </form>
    </li>
</ul>