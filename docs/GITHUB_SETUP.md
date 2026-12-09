# GitHub登録・運用手順

1. GitHubでPrivate repositoryを作成する。
2. このプロジェクトの全ファイルをリポジトリのルートへ登録する。
3. `Actions` で `PHP checks` の結果を確認する。
4. 変更はブランチで行い、Pull Requestで差分と検査結果を確認してから `main` に統合する。
5. 本番反映はステージングで検証後に行う。FTPS自動デプロイを使う場合はREADMEのSecretsを設定し、Actionsから手動実行する。

## Gitコマンド例

```bash
git init
git branch -M main
git add .
git status --short   # config.phpやDBが含まれていないことを確認
git commit -m "Initial import: FP office web system"
git remote add origin https://github.com/OWNER/REPOSITORY.git
git push -u origin main
```

`OWNER/REPOSITORY` は自分で作成したリポジトリに置き換えます。認証情報をコマンドやソースへ埋め込まないでください。
