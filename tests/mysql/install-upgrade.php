<?php
// Dedicated disposable Docker database only. This script never reads site configuration.
if (PHP_SAPI !== 'cli' || getenv('SCOMMERCE_RELEASE_MYSQL_HOST') !== 'scommerce-release-mysql') {
    throw new RuntimeException('Use the isolated scommerce-release-mysql Docker fixture.');
}
function evo() { return Illuminate\Container\Container::getInstance(); }
function config($key = null, $default = null) {
    return app('config')->get($key, $default);
}
define('EVO_CORE_PATH', '/core/');
define('EVO_BASE_PATH', '/package/');
require '/core/vendor/autoload.php';
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Seiger\sCommerce\Services\OrderDetailsEditor;
use Seiger\sCommerce\Models\sOrder;

class_alias(DB::class, 'DB');
$app = new class extends Container {
    public function runningInConsole() { return true; }
    public function getConfig($key, $default = null) { return $default; }
    public function getLoginUserID($context = '') { return 1; }
    public function hasPermission($key, $context = '') { return true; }
    public function clearCache($type) {}
    public function invokeEvent($name, $data = []) { return []; }
};
Container::setInstance($app); Facade::setFacadeApplication($app);
$_SESSION['mgrValidated'] = true;
$app->instance('config', new Illuminate\Config\Repository(['app'=>['key'=>str_repeat('x',32)],
 'seiger'=>['settings'=>['sCommerce'=>['basic'=>['main_currency'=>'UAH','available_currencies'=>['UAH']], 'product'=>['inventory_commit'=>'none']]]]]));
$app->instance('events', new Dispatcher($app));
$app->instance('db.transactions', new Illuminate\Database\DatabaseTransactionsManager());
$app->instance('log', new class { public function __call($name,$args) { return $this; } });
$app->instance('translator', new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(), 'en'));
$app->instance(Seiger\sCommerce\Checkout\sCheckout::class,new class { public function methodTitles(bool $payments):array { return $payments ? ['manual'=>'Manual'] : ['fixture'=>'Fixture carrier']; } });
spl_autoload_register(static function ($class) {
 $prefix='Seiger\\sCommerce\\';
 if(str_starts_with($class,$prefix)) {
  $file='/package/src/'.str_replace('\\','/',substr($class,strlen($prefix))).'.php';
  if(is_file($file)) require $file;
 }
},true,true);
$admin=new PDO('mysql:host=scommerce-release-mysql;charset=utf8mb4','root',getenv('SCOMMERCE_RELEASE_MYSQL_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
echo 'Server: '.$admin->query('SELECT VERSION()')->fetchColumn().PHP_EOL;
$checks=0;
$check=static function($condition,$message)use(&$checks){if(!$condition)throw new RuntimeException($message);++$checks;};
$snapshot=static function($connection){
 $result=[];
 foreach($connection->select('SHOW TABLES') as $row){
  $table=array_values((array)$row)[0];
  $data=$connection->select('SELECT * FROM '.$connection->getQueryGrammar()->wrapTable(new Illuminate\Database\Query\Expression('`'.$table.'`')));
  $data=array_map(static fn($r)=>json_encode($r,JSON_THROW_ON_ERROR),(array)$data);sort($data);
  $result[$table]=$data;
 }
 ksort($result);return $result;
};
foreach (['fresh','upgrade'] as $scenario) {
 foreach ([''=>'plain','sc_'=>'prefixed'] as $prefix=>$label) {
  $database='scommerce_release_'.$scenario.'_'.$label.'_'.bin2hex(random_bytes(3));
  $admin->exec('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $capsule=new Capsule($app); $capsule->addConnection(['driver'=>'mysql','host'=>'scommerce-release-mysql', 'database'=>$database,
   'username'=>'root','password'=>getenv('SCOMMERCE_RELEASE_MYSQL_PASSWORD'),'charset'=>'utf8mb4','collation'=>'utf8mb4_unicode_ci','prefix'=>$prefix,'strict'=>$scenario==='fresh']);
  $capsule->setEventDispatcher($app['events']);$capsule->setAsGlobal();$capsule->bootEloquent();
  $manager=$capsule->getDatabaseManager();$app->instance('db',$manager);$app->instance('db.schema',$capsule->schema());Facade::clearResolvedInstances();
  $connection=$capsule->getConnection();$connection->setTransactionManager($app['db.transactions']);
  $repository=new DatabaseMigrationRepository($manager,'migrations');$repository->createRepository();
  $migrator=new Migrator($repository,$manager,new Filesystem(),$app['events']);
  $migrator->run(['/core/database/migrations']);
  $migrator->run(['/core/vendor/seiger/stask/database/migrations']);
  $path=$scenario==='upgrade'?'/baseline':'/package';
  $migrator->run([$path.'/database/migrations']);
  $expected=count(glob($path.'/database/migrations/*.php'));
  $check(count($migrator->getMigrationFiles([$path.'/database/migrations']))===$expected,'All package migrations discovered');
  foreach(['s_orders','s_order_payments','s_payment_operations','s_checkout_submissions','s_products','s_reviews','s_workers']as$table) $check(Schema::hasTable($table),'Installed '.$table);
  $check(DB::table('site_templates')->where('templatealias','s_commerce_product')->count()===1,'Product template installed once');
  $check(DB::table('role_permissions')->where('role_id',1)->where('permission','scommerce_orders_edit')->count()===1,'Manager permission installed');
  $product=DB::table('s_products')->insertGetId(['sku'=>'FIXTURE','alias'=>'fixture','published'=>1,'inventory'=>12,'price_regular'=>'80.12345','currency'=>'UAH']);
  DB::table('s_product_category')->insert(['product'=>$product,'category'=>5,'scope'=>'primary','position'=>7]);
  $order=DB::table('s_orders')->insertGetId(['identifier'=>'fixture-order','reference'=>'12345','uuid'=>'11111111-1111-4111-8111-111111111111','currency'=>'UAH','cost'=>'100.00000',
   'delivery_info'=>json_encode(['method'=>'fixture','payer'=>'order','cost'=>20]),
   'payment_info'=>json_encode(['method'=>'manual']), 'products'=>json_encode([['id'=>$product,'quantity'=>1,'priceNumber'=>80]]),
   'totals'=>json_encode(['shipping_gross'=>20,'shipping_net'=>16,'tax_total'=>4,'grand_total'=>100]),
   'meta'=>json_encode(['checkout'=>['mode'=>'test','marker'=>'keep']]),'history'=>json_encode([['action'=>'fixture']])]);
  $payment=DB::table('s_order_payments')->insertGetId(['order_id'=>$order,'sequence'=>1,'kind'=>'deposit','status'=>'captured','amount'=>25,'currency'=>'UAH','provider'=>'manual','provider_ref'=>'fixture-receipt','metadata'=>json_encode(['preserve'=>true])]);
  DB::table('s_reviews')->insert(['product'=>$product,'name'=>'Fixture','message'=>'Keep me','published'=>1,'rating'=>5]);
  $schemaBefore = [];
  foreach (['s_attribute_translates','s_attribute_values','s_product_translates','s_reviews'] as $table) {
   $schemaBefore[$table] = Schema::getColumns($table);
  }
  $before=$snapshot($connection);
  $connection->statement("SET SESSION sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
  $check(str_contains($connection->selectOne('SELECT @@session.sql_mode AS mode')->mode,'STRICT_TRANS_TABLES'), 'Upgrade runs in strict mode');
  $ran=$repository->getRan();
  $migrator->run(['/package/database/migrations']);
  foreach ($schemaBefore as $table=>$columnsBefore) {
   $columnsAfter = Schema::getColumns($table);
   foreach ($columnsBefore as &$column) unset($column['default']);
   unset($column);
   foreach ($columnsAfter as &$column) unset($column['default']);
   unset($column);
   $check($columnsBefore === $columnsAfter, 'Types, collation, comments and nullability preserved: '.$table);
  }
  $after=$snapshot($connection);
  unset($before[$prefix.'migrations'], $after[$prefix.'migrations']);
  $check($after===$before,'Upgrade preserves every business row');
  $check(count($repository->getRan())===count($ran)+($scenario==='upgrade'?1:0),'Only the expected repair migration is recorded');
  $migrator->run(['/package/database/migrations']);
  $repeat=$snapshot($connection); unset($repeat[$prefix.'migrations']);
  $check($repeat===$before,'Second update preserves all business rows');
  $connection->statement("SET SESSION sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
  $check(count($migrator->getMigrationFiles(['/package/database/migrations']))===24, 'Current migration list includes repair');
  foreach (['s_attribute_translates'=>['introtext','content'],'s_attribute_values'=>['base'],'s_product_translates'=>['introtext','content'],'s_reviews'=>['message']] as $table=>$fields) {
   $defs=array_column(Schema::getColumns($table),null,'name');
   foreach ($fields as $field) $check($defs[$field]['default']!==null, 'Text default exists: '.$table.'.'.$field);
  }
  $attribute = DB::table('s_attributes')->insertGetId(['alias'=>'defaults', 'helptext'=>'']);
  DB::table('s_attribute_translates')->insert(['attribute'=>$attribute]);
  DB::table('s_attribute_values')->insert(['attribute'=>$attribute,'alias'=>'defaults','code'=>'defaults']);
  DB::table('s_product_translates')->insert(['product'=>$product]);
  $review = DB::table('s_reviews')->insertGetId(['product'=>$product,'name'=>'Default fixture']);
  foreach (['s_attribute_translates'=>['introtext','content'],'s_attribute_values'=>['base'],'s_product_translates'=>['introtext','content'],'s_reviews'=>['message']] as $table=>$fields) {
   $row = (array) DB::table($table)->orderByDesc(array_key_first(array_column(Schema::getColumns($table),null,'name')))->first();
   foreach ($fields as $field) $check($row[$field] === '', 'Omitted text persists as empty string: '.$table.'.'.$field);
  }
  $repair = require '/package/database/migrations/2026_12_21_000000_restore_mysql_text_defaults.php';
  $beforeRepair = $snapshot($connection);
  $repair->up();
  $check($snapshot($connection) === $beforeRepair, 'Direct repair repeat preserves every row');
  $columns=DB::select('SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?',[$database,$prefix.'s_orders','cost']);
  $check($columns[0]->COLUMN_TYPE==='decimal(12,5)','Real MySQL order precision');
  $edited=sOrder::query()->findOrFail($order);
  OrderDetailsEditor::apply($edited,['delivery'=>['method'=>'fixture','payer'=>'order','cost'=>'70']],1);
  $edited->saveQuietly();$edited->refresh();
  $check((float)$edited->cost===150.0 && (float)$edited->totals['grand_total']===150.0 && (float)$edited->totals['shipping_gross']===70.0,'Persisted delivery totals are consistent');
  $check(DB::table('s_order_payments')->where('id',$payment)->first()->amount==='25.00','Historical receipt unchanged');
  $check($edited->reference==='12345' && $edited->meta['checkout']['marker']==='keep','Order identity and integration data preserved');
  OrderDetailsEditor::apply($edited,['payment'=>['total'=>'9999999.99','amount_reason'=>'Boundary']],1);
  $edited->saveQuietly();$edited->refresh();
  $check((float)$edited->cost===9999999.99,'Maximum cent amount persists in real MySQL');
  foreach(['payment','delivery']as$field){
   try {
    $changes=$field==='payment'?['payment'=>['total'=>'10000000','amount_reason'=>'Overflow']]:['delivery'=>['method'=>'fixture','payer'=>'order','cost'=>'10000000']];
    OrderDetailsEditor::apply($edited,$changes,1);throw new RuntimeException('Overflow accepted');
   } catch(Illuminate\Http\Exceptions\HttpResponseException $e){$check($e->getResponse()->getStatusCode()===422,'Overflow rejected for '.$field);}
  }
  try {DB::table('s_orders')->where('id',$order)->update(['cost'=>'10000000']);throw new RuntimeException('MySQL accepted overflow');}
  catch(Illuminate\Database\QueryException $e){$check(str_contains($e->getMessage(),'Out of range'),'Server independently rejects out-of-range DECIMAL');}
  $grammar = $connection->getQueryGrammar();
  $connection->unprepared('ALTER TABLE '.$grammar->wrapTable('s_attribute_values')." MODIFY COLUMN base TINYTEXT NOT NULL DEFAULT ('merchant') COMMENT 'Keep this comment'");
  $connection->unprepared('ALTER TABLE '.$grammar->wrapTable('s_reviews').' MODIFY COLUMN message MEDIUMTEXT NULL');
  $customBefore = [Schema::getColumns('s_attribute_values'), Schema::getColumns('s_reviews')];
  $repair->up();
  $repair->down();
  $check($customBefore === [Schema::getColumns('s_attribute_values'), Schema::getColumns('s_reviews')], 'Custom defaults and nullable text preserved, including rollback');
  Schema::drop('s_attribute_translates');
  $repair->up();
  $check(!Schema::hasTable('s_attribute_translates'), 'Missing tables skipped without recreating merchant schema');
  echo "PASS $scenario/$label: $expected package migrations; preserved data and actual MySQL writes\n";
 }
}
echo "PASS $checks MySQL install/upgrade checks\n";