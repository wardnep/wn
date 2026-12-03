@servers(['prod' => ['user01@athikit -p14321'], 'local' => '127.0.0.1'])

@setup
    $projectPath = getcwd();
@endsetup

@task('test', ['on' => 'local'])
    cd {{ $projectPath }}
    php artisan test
@endtask

@story('deploy')
    {{-- test --}}
    deploy-release
@endstory

@task('deploy-release', ['on' => 'prod'])
    set -e
    cd /var/www/wn
    release=$(date +%Y%m%d%H%M%S)
    GIT_SSH_COMMAND="ssh -i ~/.ssh/id_ed25519_deploy -o StrictHostKeyChecking=no" \
        git clone git@github.com:wardnep/wn.git "$release"
    cd "$release"
    ln -s ../env .env

    docker compose -p wn -f docker-compose.prod.yml build --pull
    docker compose -p wn -f docker-compose.prod.yml run --rm app php artisan migrate --force
    docker compose -p wn -f docker-compose.prod.yml up -d --remove-orphans

    cd /var/www/wn
    ln -sfn "$release" current
    find . -mindepth 1 -maxdepth 1 -type d -name '20*' | sort | head -n -2 | xargs -r rm -rf
@endtask
