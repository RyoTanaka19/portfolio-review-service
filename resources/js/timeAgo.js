const MINUTE = 60;
const HOUR = 60 * MINUTE;
const DAY = 24 * HOUR;

// 「5分前」のような文にする（1週間より前は、日付にする）
export default function timeAgo(value, now = Date.now()) {
    const date = new Date(value);
    const seconds = (now - date) / 1000;

    if (seconds < MINUTE) return "たった今";
    if (seconds < HOUR) return `${Math.floor(seconds / MINUTE)}分前`;
    if (seconds < DAY) return `${Math.floor(seconds / HOUR)}時間前`;
    if (seconds < 7 * DAY) return `${Math.floor(seconds / DAY)}日前`;
    return date.toLocaleDateString("ja-JP");
}
