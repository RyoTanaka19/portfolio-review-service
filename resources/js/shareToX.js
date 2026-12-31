// Xに投稿できる長さ（日本語は1文字を2、英数字は1と数える。URLは長さに関係なく23）
const LIMIT = 280;
const URL_LENGTH = 23;

const lengthOf = (char) => {
    const code = char.codePointAt(0);
    return code <= 0x10ff ||
        (code >= 0x2000 && code <= 0x200d) ||
        (code >= 0x2010 && code <= 0x201f) ||
        (code >= 0x2032 && code <= 0x2037)
        ? 1
        : 2;
};
export const xLength = (text) =>
    [...text].reduce((sum, char) => sum + lengthOf(char), 0);

// 収まらないときは、途中で切って「…」を付ける
const shorten = (text, max) => {
    if (xLength(text) <= max) return text;
    let result = "";
    let rest = max - xLength("…");
    for (const char of text) {
        rest -= lengthOf(char);
        if (rest < 0) break;
        result += char;
    }
    return `${result.trimEnd()}…`;
};

// 作品をXで共有する画面のURL（作品名・作成者を入れ、残りの長さに説明を収める）
export default function shareToX({ title, description, user_name, service_url }) {
    const head = `${shorten(title, 80)}\n\n`;
    const foot = `\n作成者: ${shorten(user_name ?? "不明", 40)}`;
    const rest = LIMIT - URL_LENGTH - 1 - xLength(head + foot); // 1は、URLの前の空白
    const body = (description ?? "").replaceAll("\r\n", "\n").trim(); // 保存した改行は「\r\n」になっている
    const text = head + shorten(body, rest) + foot;

    return `https://x.com/intent/tweet?text=${encodeURIComponent(
        text
    )}&url=${encodeURIComponent(service_url)}`;
}
