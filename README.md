# COACHTECH お問い合わせ管理
### 概要
本システムは、ユーザーの日々の出退勤時刻および休憩時間を管理するWebシステムです。
#### 主な機能概要
- **一般ユーザー向け機能**:
  - 出勤・退勤・休憩開始・休憩終了の打刻
  - 履歴確認
  - 勤怠の修正申請
  - 6ヶ月分の集計レポート
- **管理者向け機能**:
  - 日別勤怠確認
  - スタッフ一覧・スタッフ別月別勤怠確認・CSV出力（ダウンロード機能）
  - ユーザーの修正申請承認
- **公開API機能**:
  - 勤怠一覧取得（ページネーション・検索フィルター付き）・詳細取得・新規登録・更新・削除

---

### ER図
プロジェクト内のデータベース設計図です。

![ER図](./docs/images/attendance-app-ER.png)
### 環境構築手順
ターミナルを開き、以下の手順で環境を構築してください。
※Windowsの方へ：WSL（Ubuntu）のターミナルで実行してください（PowerShellでは動きません）。
#### 前提条件
- **Docker Desktop** がインストールされ、起動していること
- **Git** が利用可能であること

#### 1. プロジェクトをクローン
プロジェクトをローカルにダウンロードします。
```bash
git clone https://github.com/kikukawa-hiromi/attendance-app.git attendance-app
```
#### 2. プロジェクトディレクトリに移動
```bash
cd attendance-app
```
#### 3. 環境変数ファイルを作成
.env.exampleファイルを、.envファイルにコピーします。
```bash
cp .env.example .env
```
#### 4. Composerパッケージをインストール
Dockerを使用してComposerパッケージをインストールします。
```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer install
```
#### 5. Laravel Sailをインストール
```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer require laravel/sail --dev
```
#### 6. Sailの設定ファイルをパブリッシュ（MySQLを選択）
```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    php artisan sail:install --with=mysql,mailpit
```
#### 7. 環境変数ファイルの確認
.env ファイルを開き、データベース接続情報が以下と一致していることを確認します。
```bash
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```
#### 8. Docker環境を起動
コンテナを起動します。初回はイメージのビルドに数分かかる場合があります。
```bash
./vendor/bin/sail up -d
```
#### 9. アプリケーションキーを生成
Laravelの暗号化キーを生成します。
```bash
./vendor/bin/sail artisan key:generate
```
#### 10. データベースの準備
テーブルを作成し、テストデータを投入します。
```bash
./vendor/bin/sail artisan migrate:fresh --seed
```
#### 11. NPM依存パッケージのインストール
```bash
sail npm install
```
#### 12. Vite開発サーバーの起動
注意: sail npm run dev は実行したままにしておく必要があります。
```bash
sail npm run dev
```
#### 13. ログイン情報
- **一般ユーザー**:
  - ユーザー１　メールアドレス：user1@example.com　パスワード：password
  - ユーザー２　メールアドレス：user2@example.com　パスワード：password
- **管理者ユーザー**:
  - ユーザー３　メールアドレス：user3@example.com　パスワード：password
### 使用技術
- バックエンド: PHP 8.2 / Laravel 10.0
- データベース: MySQL 8.0
- メール: Mailpit
- 開発環境: Docker / Laravel Sail
- フロントエンド: Blade, Tailwind CSS, Vite
- コード整形・テスト: Laravel Pint, PHPUnit
- ソース管理: Git, GitHub
### API エンドポイント一覧

| メソッド | パス | 処理概要 |
| :--- | :--- | :--- |
| `GET` | `/api/v1/attendance-records` | 勤怠一覧を取得 |
| `GET` | `/api/v1/attendance-records/{attendanceRecord}` | 勤怠詳細を取得 |
| `POST` | `/api/v1/attendance-records` | 勤怠を新規登録 |
| `PUT` | `/api/v1/attendance-records/{attendanceRecord}` | 勤怠を更新 |
| `DELETE` | `/api/v1/attendance-records/{attendanceRecord}` | 勤怠を削除 |
### 開発環境URL
- Webアプリケーション: http://localhost
- DB管理 (phpMyAdmin): http://localhost:8080
- メール管理 (Mailpit): http://localhost:8025
### 作成者
菊川　裕美