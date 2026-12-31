import { Link } from "@inertiajs/react";
import { LegalList, LegalPage, LegalSection } from "@/Components/LegalPage";

const linkClass = "text-blue-600 underline hover:text-blue-800";

export default function Privacy() {
    return (
        <LegalPage
            title="プライバシーポリシー"
            dates={["2025年9月28日 制定", "2027年1月1日 改定"]}
        >
            <p>
                このプライバシーポリシー（以下「本ポリシー」）は、ポートフォリオレビューサービス（以下「本サービス」）での、利用者の情報の扱いを定めるものです。本サービスは、個人（以下「運営者」）が運営しています。
            </p>

            <LegalSection title="1. 取得する情報">
                <p>運営者は、次の情報を取得します。</p>
                <LegalList
                    items={[
                        "登録するとき：ユーザー名、メールアドレス、パスワード。Googleで登録するときは、Googleアカウントの名前・メールアドレス・識別番号",
                        "プロフィールに登録したもの：プロフィール画像、GitHubのURL、使っている技術のタグ",
                        "本サービスに入力したもの：作品の情報、レビュー、AI相談の内容とAIの回答、お気に入り",
                        "ログイン中に作品のサイトを開いた記録：開いた人・作品・日付",
                        "利用するときに自動で送られるもの：IPアドレス、ブラウザの種類、Cookie",
                        "お問い合わせのときに入力したもの：お名前、メールアドレス、内容（メールで受け取り、本サービスのデータベースには保存しません）",
                    ]}
                />
            </LegalSection>

            <LegalSection title="2. 利用する目的">
                <LegalList
                    items={[
                        "登録の受付、本人の確認、ログインのため",
                        "作品やレビューの表示、お知らせなど、本サービスの機能を提供するため",
                        "作品を投稿した人に、サイトが開かれた人数を日ごと・タグごとに見せるため（だれが開いたかは見せません）",
                        "パスワードの再設定など、必要なメールを送るため",
                        "不正な利用を防ぎ、障害を調べるため",
                        "お問い合わせに答えるため",
                    ]}
                />
                <p>広告や宣伝には使いません。</p>
            </LegalSection>

            <LegalSection title="3. 公開される情報">
                <LegalList
                    items={[
                        "投稿した作品とレビューは、ユーザー名とともに、ログインしていない人にも公開されます。",
                        "プロフィール（ユーザー名・画像・GitHubのURL・タグ・投稿した作品）は、ログインしている利用者に公開されます。",
                        "メールアドレスは、ほかの利用者には公開しません。",
                    ]}
                />
            </LegalSection>

            <LegalSection title="4. AIに送る内容">
                <p>
                    「AI相談」では、AI（Anthropic社のClaude）を使います。そのため、AI相談に入力された次の内容を、Anthropic社に送ります。
                </p>
                <LegalList
                    items={[
                        "サービス名",
                        "サービスの概要",
                        "ターゲットユーザー",
                        "悩み・相談したいこと",
                    ]}
                />
                <p>
                    ユーザー名・メールアドレス・パスワードは、AIに送りません。氏名や連絡先など、個人を特定できる情報は入力しないでください。
                </p>
                <p>
                    送った内容は、Anthropic社の規約とプライバシーポリシーに従って扱われます。詳しくは
                    <a
                        href="https://www.anthropic.com/legal/privacy"
                        target="_blank"
                        rel="noopener noreferrer"
                        className={linkClass}
                    >
                        Anthropic社のプライバシーポリシー
                    </a>
                    をご覧ください。
                </p>
            </LegalSection>

            <LegalSection title="5. 外部のサービスの利用と第三者への提供">
                <LegalList
                    items={[
                        "サーバーの運用、画像の保存、メールの送信、Googleでのログイン、AI相談のために、外部のサービスを使います。それぞれに必要な範囲で、情報を扱わせることがあります。",
                        "上の場合と、法令にもとづく場合を除き、利用者の同意なく、個人情報を第三者に渡しません。",
                    ]}
                />
            </LegalSection>

            <LegalSection title="6. Cookie">
                <p>
                    ログインした状態を保つためと、不正な操作を防ぐために、Cookieを使います。広告のためのCookieは使いません。
                </p>
            </LegalSection>

            <LegalSection title="7. 安全のための対策">
                <LegalList
                    items={[
                        "パスワードは、元の文字に戻せない形に変えて保存します。運営者も読むことはできません。",
                        "ログインや登録の回数に制限を設け、不正な利用を防ぎます。",
                    ]}
                />
            </LegalSection>

            <LegalSection title="8. 情報の確認・修正・削除">
                <LegalList
                    items={[
                        "登録した情報は、プロフィール編集の画面から、いつでも確認・修正できます。",
                        "退会すると、アカウントと、投稿した作品・レビュー・AI相談の履歴・お気に入り・届いたお知らせを削除します。",
                        "作品のサイトを開いた記録は、だれが開いたかわからない形にして残ります。",
                        "ほかの利用者にすでに届いたお知らせ（ユーザー名やレビューの内容を含むもの）は残ります。削除を希望する場合は、お問い合わせください。",
                    ]}
                />
            </LegalSection>

            <LegalSection title="9. 本ポリシーの変更">
                <p>
                    運営者は、必要に応じて本ポリシーを変更することがあります。変更するときは、変更後の内容と効力が生じる日を、本サービス上に掲載してお知らせします。
                </p>
            </LegalSection>

            <LegalSection title="10. お問い合わせ">
                <p>
                    情報の開示・訂正・利用停止・削除のご希望や、本ポリシーに関するご質問は、
                    <Link href={route("contact")} className={linkClass}>
                        お問い合わせの画面
                    </Link>
                    からご連絡ください。
                </p>
            </LegalSection>
        </LegalPage>
    );
}
