<?php
namespace Database\Seeders;
use App\Models\Gedung; use App\Models\LineProduksi; use App\Models\Mesin; use App\Models\Role; use App\Models\Shift; use App\Models\User; use Illuminate\Database\Seeder; use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder {
 public function run(): void {
  $roles=[['nama_role'=>'Operator','hak_akses'=>'operator','deskripsi'=>'Melaporkan kerusakan mesin'],['nama_role'=>'Leader Area','hak_akses'=>'leader_area','deskripsi'=>'Verifikasi laporan kerusakan'],['nama_role'=>'Teknisi','hak_akses'=>'teknisi','deskripsi'=>'Melakukan perbaikan mesin'],['nama_role'=>'Maintenance Support','hak_akses'=>'maintenance_support','deskripsi'=>'Mengelola data mesin'],['nama_role'=>'Data Entry','hak_akses'=>'data_entry','deskripsi'=>'Mengelola data master'],['nama_role'=>'CEO','hak_akses'=>'ceo','deskripsi'=>'Monitoring dan analitik']];
  foreach($roles as $r) Role::updateOrCreate(['nama_role'=>$r['nama_role']],$r);
  $shifts=[['nama_shift'=>'Pagi','jam_mulai'=>'06:00','jam_selesai'=>'14:00','warna'=>'#10b981','status_aktif'=>1],['nama_shift'=>'Siang','jam_mulai'=>'14:00','jam_selesai'=>'22:00','warna'=>'#f59e0b','status_aktif'=>1],['nama_shift'=>'Malam','jam_mulai'=>'22:00','jam_selesai'=>'06:00','warna'=>'#6366f1','status_aktif'=>1]];
  foreach($shifts as $s) Shift::updateOrCreate(['nama_shift'=>$s['nama_shift']],$s);
  $gedung=Gedung::updateOrCreate(['kode_gedung'=>'GDG-A'],['nama_gedung'=>'Gedung A','lokasi'=>'Area Produksi Utama']);
  $line=LineProduksi::updateOrCreate(['kode_line'=>'LN-AUT'],['id_gedung'=>$gedung->id_gedung,'nama_line_produksi'=>'Line Automotive Sensor','deskripsi'=>'Produksi sensor otomotif']);
  Mesin::updateOrCreate(['kode_mesin'=>'CNC-01'],['id_line_produksi'=>$line->id_line_produksi,'nama_mesin'=>'Mesin CNC 01','kondisi_mesin'=>'baik','tanggal_instalasi'=>'2020-01-15']);
  $accounts=[['nik'=>'DE00001','nama_user'=>'Data Entry Demo','email'=>'dataentry@laporin.local','nama_role'=>'Data Entry'],['nik'=>'OP00001','nama_user'=>'Operator Produksi','email'=>'operator@laporin.local','nama_role'=>'Operator'],['nik'=>'LE00001','nama_user'=>'Leader Area','email'=>'leader@laporin.local','nama_role'=>'Leader Area'],['nik'=>'TK00001','nama_user'=>'Teknisi Utama','email'=>'teknisi@laporin.local','nama_role'=>'Teknisi'],['nik'=>'MS00001','nama_user'=>'Maintenance Support','email'=>'maintenance@laporin.local','nama_role'=>'Maintenance Support'],['nik'=>'CE00001','nama_user'=>'CEO Supervisor','email'=>'supervisor@laporin.local','nama_role'=>'CEO']];
  foreach($accounts as $a){User::updateOrCreate(['email'=>$a['email']],['nik'=>$a['nik'],'id_role'=>Role::where('nama_role',$a['nama_role'])->value('id_role'),'nama_user'=>$a['nama_user'],'password'=>Hash::make('password'),'status_aktif'=>1,'wajib_ganti_password'=>0]);}
 }
}
