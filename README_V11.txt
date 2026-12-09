FP事務所 第11版
追加: 主要管理操作の監査ログ、管理者専用 audit.php、絞り込みとCSV出力。
DBは既存の data/fp_office.sqlite を保持し、bootstrap.php が audit_logs テーブルを追加します。
ログ対象: 案件更新、予約枠追加/閉鎖、担当者追加/状態変更、報告書保存、顧客招待、管理者メッセージ。
注意: 全閲覧・ログイン失敗・DB直接変更は記録しません。改ざん防止の外部保管は未実装。
PHP構文検査のみで、SQLite実動作・Windows/XAMPP確認は別途必要です。
