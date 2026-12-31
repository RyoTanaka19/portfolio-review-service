@component('mail::message')
<div style="text-align: center;">

# パスワード再設定

{{ $name }} 様

以下のリンクをクリックして、パスワードを再設定してください。

@component('mail::button', ['url' => $url])
パスワード変更
@endcomponent

このリンクの有効期限は15分です。

@if ($usesGoogle)
このアカウントは、Googleでもログインできます。その場合、パスワードの再設定は必要ありません。

@endif

もし心当たりがない場合は、このメールは無視してください。

ポートフォリオレビューサービス

</div>
@endcomponent
