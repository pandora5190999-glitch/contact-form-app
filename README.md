## プロジェクト名
お客様お問い合わせフォーム

## 概要
お客様からのお問い合わせを受け付け、管理者が
お問い合わせ情報を検索・閲覧・管理するWebアプリケーションです。

主な機能は以下のとおりです。

- お問い合わせフォーム・確認画面・登録完了画面
- ユーザー登録・ログイン・ログアウト
- お問い合わせ一覧・詳細表示
- 氏名・メールアドレス・性別・カテゴリ・日付による検索
- ページネーション（7件ずつ表示）
- お問い合わせの削除
- タグの登録・編集・削除
- CSVエクスポート
- APIによるお問い合わせのCRUD操作

## ER図
![ER図](ER.drawio.png)

## 環境構築手順
1. リポジトリをクローン
```
git clone git@github.com:pandora5190999-glitch/contact-from-app.git
cd contact-from-app
```


2. 環境変数の設定
```
cp .env.example .env
```

```
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

3. Laravelパッケージのインストール
```
docker run --rm \
  -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" \
  -w /var/www/html \
  laravelsail/php82-composer:latest \
  composer install
```

4. Laravel Sailの起動
```
./vendor/bin/sail up -d
```

5. アプリケーションキーの作成
```
./vendor/bin/sail artisan key:generate
```

6. データベースのマイグレーションとシーディング
```
./vendor/bin/sail artisan migrate --seed
```

7. フロントエンド用パッケージのインストール
```
./vendor/bin/sail npm ci
```

8. フロントエンド用ビルドサーバの起動
```
./vendor/bin/sail npm run dev
```

9. テストの実行

開発用データベース（laravel）とテスト用データベース（testing）を分離しています。
テスト用データベースはMySQLコンテナの初期化時に作成されます。

最初にテスト用データベースの安全性を確認します。

```
./vendor/bin/sail artisan test --filter=DatabaseSafetyTest
```

安全性確認テストが成功した場合のみ、全テストを実行します。

```
./vendor/bin/sail artisan test
```

Laravel Pintによるコード品質の確認

```
./vendor/bin/sail bin pint --test
```

## テスト用ユーザ
```
ユーザ名：Test User
メールアドレス：test@example.com
パスワード：password
```

## 使用技術
- PHP-FPM
- Docker
- Docker Compose
- Laravel Sail
- phpMyAdmin
- Blade
- Laravel Fortify
- Tailwind CSS 3.4
- JavaScript
- Alpine.js
- Vite 5
- PHPUnit
- Laravel Pint
- Faker
- Git / GitHub
- PHP 8.2
- Laravel 10.x
- MySQL 8.0
- Nginx

## APIエンドポイント一覧
| HTTPメソッド | エンドポイント | 概要 |
| --- | --- | --- |
| GET | /api/v1/contacts | お問い合わせ一覧取得 |
| POST | /api/v1/contacts | お問い合わせ新規登録 |
| GET | /api/v1/contacts/{contact} | お問い合わせ詳細取得 |
| PUT | /api/v1/contacts/{contact} | お問い合わせ更新 |
| DELETE | /api/v1/contacts/{contact} | お問い合わせ削除 |

課題の仕様に基づき、APIには認証を設定していません。
Laravel Sanctumは使用していません。

本アプリケーションは学習・ローカル開発用です。
依存パッケージには未解消のセキュリティ警告が残っているため、
本番環境への公開には追加のセキュリティ対策が必要です。

## 開発環境URL
- お問い合わせフォーム：http://localhost/
- サンクスページ：http://localhost/thanks
- ユーザー登録画面：http://localhost/register
- ログイン画面：http://localhost/login
- 管理画面：http://localhost/admin
- REST API：http://localhost/api/v1/contacts
- phpMyAdmin：http://localhost:8080

## 作成者
佐々木　裕貴
