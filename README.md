# ファイナンシャルプランナー事務所 Webシステム

PHP 8.x + SQLite で動作する、ファイナンシャルプランナー事務所向けWebシステムです。GitHubをソースコード管理・変更履歴・自動検査の中心にし、実際のWeb実行はPHP対応レンタルサーバーまたは自社サーバーで行います。

> **重要:** GitHub PagesはPHPを実行できません。このリポジトリをGitHub Pagesに公開しても、相談受付・ログイン・予約・顧客管理・SQLite保存は動作しません。

## 機能

- 事務所案内、サービス、料金、相談の流れ、FAQ、問い合わせ等の公開ページ
- PHPによる相談受付とSQLite保存
- 管理者ログイン、相談案件管理、CSV出力
- 予約枠管理、顧客マイページ、顧客招待、メッセージ
- ライフプラン試算、比較、相談報告書
- 担当者管理、期限管理、バックアップ出力、監査ログ

## 動作要件

- PHP 8.1以上（推奨 PHP 8.2以上）
- PDO_SQLite / SQLite3 / mbstring
- Apache等のPHP対応Webサーバー
- HTTPS（本番運用では必須）

## GitHubへの登録

1. GitHubで新しい**Private repository**を作成します。例: `fp-office-system`。
2. このフォルダーの内容をリポジトリのルートに登録します（`index.html` と `setup.php` が最上位にある状態）。
3. `main` ブランチへ push します。
4. `Actions` タブで `PHP checks` が成功することを確認します。

GitHub上ではソースコードを管理します。顧客情報を含むDBや実運用設定は絶対にコミットしないでください。

## ローカルWindows / XAMPP

1. XAMPPを導入し、Apacheを起動します。
2. リポジトリの内容を `C:\xampp\htdocs\fp-office-system\` に配置します。
3. `C:\xampp\php\php.ini` で次の拡張を有効にします（行頭の `;` を外す）。
   - `extension=pdo_sqlite`
   - `extension=sqlite3`
   - `extension=mbstring`
4. Apacheを再起動します。
5. `http://localhost/fp-office-system/setup.php` を開き、管理者を初期登録します。
6. `http://localhost/fp-office-system/` で公開ページ、`login.php` で管理画面を確認します。

初回セットアップ後は `setup.php` を削除するか、Webサーバー側でアクセスを禁止してください。実データを入れる前に、テスト用の架空データで各機能を確認します。

## 本番PHPサーバーへの配置

- PHPと上記3拡張に対応するサーバーを用意します。
- HTTPSを有効化し、ドメイン・タイムゾーン・メール配送設定を行います。
- このリポジトリのアプリケーションファイルをドキュメントルートへ配置します。
- `config.example.php` を参考に、サーバー上で `config.php` を作成し、実際のメールアドレス等を設定します。`config.php` はGitHubへ登録しません。
- `data/` がPHP実行ユーザーから書き込み可能で、外部から直接アクセスできないことを確認します。
- `setup.php` は管理者初期登録後に削除またはアクセス禁止にします。
- メール送信はサーバーの `mail()` / SMTP環境に依存します。設定後にテスト送信・到達確認が必要です。

## GitHub Actionsによる自動検査

`.github/workflows/php-check.yml` は push / pull request ごとにPHP構文検査を実行し、設定ファイル・SQLite DBがGit管理対象に含まれていないかを確認します。これは構文・ファイル管理の検査であり、実際のDB接続や画面操作のE2Eテストではありません。

## FTPS自動デプロイ（任意）

`.github/workflows/deploy-ftps.yml` は手動実行専用です。利用する場合はGitHubリポジトリの `Settings > Secrets and variables > Actions` に次のSecretsを登録します。

- `FTP_SERVER`: サーバー名
- `FTP_USERNAME`: FTP/FTPSユーザー名
- `FTP_PASSWORD`: FTP/FTPSパスワード
- `FTP_SERVER_DIR`: 配置先ディレクトリ（末尾 `/` を付ける）

サーバーがFTPSに対応していることを確認してから `Actions > Deploy to PHP hosting (FTPS) > Run workflow` を実行します。DB、`config.php`、`.env`、ログはデプロイ対象から除外しています。初回は必ずステージング環境で試し、サーバー側の既存ファイル・配置先・バックアップを確認してください。SFTP専用サーバーではこのワークフローは使えません。

## データとセキュリティ

- `data/` 内のSQLite DB、WAL/SHMファイル、バックアップはGitに登録しません。
- `config.php`、`.env`、パスワード、APIキー、顧客情報をコミットしません。
- リポジトリはPrivateにし、アクセス権を必要最小限にします。
- DBバックアップはGitHubへ push せず、アクセス制御された別の保管先に暗号化して保管します。
- 本番公開前に、HTTPS、MFA、ログイン試行制限、権限分離、監査ログ保全、バックアップ復元、個人情報保護方針・利用規約、脆弱性診断を確認します。

## 検証状況

このパッケージではPHP構文検査とGitHub Actionsの設定を用意しています。作成時の実行環境ではPHP 8.4.24を確認しましたが、`pdo_sqlite` / `sqlite3` / `mbstring` が利用できませんでした。そのためSQLiteへの接続、ログイン、相談登録、予約競合、顧客データ分離、メール配送、Windows/XAMPPでのブラウザー動作は**未検証**です。GitHub Actionsでは必要拡張を含むPHP環境で構文検査しますが、実運用の動作保証にはなりません。
