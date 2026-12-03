@php($device = \App\Support\Auditing\AuditDevicePresenter::present($getRecord()->user_agent))
<p>{{ implode(' · ', array_column($device, 'label')) }}</p>
