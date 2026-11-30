<?php

namespace Modules\FormBuilder\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\FormBuilder\Models\Form;
use Modules\FormBuilder\Models\FormSubmission;

class FormBuilderServiceProvider extends BaseModuleServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap([
            'form' => Form::class,
            'form_submission' => FormSubmission::class,
        ]);

        parent::boot();
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'forms',
            'label' => 'Forms',
            'icon' => 'fas fa-wpforms',
            'order' => 125,
        ]);

        $menu->add('admin', [
            'key' => 'forms.all',
            'parent' => 'forms',
            'label' => 'All Forms',
            'route' => 'admin.forms.index',
            'active' => 'admin.forms.index',
            'permission' => 'settings.view',
            'order' => 10,
        ]);

        $menu->add('admin', [
            'key' => 'forms.create',
            'parent' => 'forms',
            'label' => 'Add Form',
            'route' => 'admin.forms.create',
            'active' => 'admin.forms.create',
            'permission' => 'settings.edit',
            'order' => 20,
        ]);

        $menu->add('admin', [
            'key' => 'forms.kyc',
            'parent' => 'forms',
            'label' => 'KYC Form',
            'route' => 'admin.forms.kyc',
            'active' => 'admin.forms.kyc*',
            'permission' => 'vendors.edit',
            'order' => 30,
        ]);

        $menu->add('admin', [
            'key' => 'forms.submissions',
            'parent' => 'forms',
            'label' => 'Submissions',
            'route' => 'admin.forms.submissions.index',
            'active' => 'admin.forms.submissions.*',
            'permission' => 'vendors.view',
            'order' => 40,
        ]);

        $menu->add('vendor', [
            'key' => 'kyc',
            'label' => 'KYC',
            'icon' => 'fas fa-id-card',
            'route' => 'vendor.kyc.edit',
            'active' => 'vendor.kyc.*',
            'order' => 155,
        ]);
    }
}
