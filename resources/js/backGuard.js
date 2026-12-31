// ブラウザの「戻る」を、Inertiaが画面を作り直す前に受け止めるための入り口
// 受け取る順番は登録した順なので、app.jsx でInertiaより先に読み込む
export const backGuard = { handler: null };

window.addEventListener("popstate", (event) => backGuard.handler?.(event), true);
