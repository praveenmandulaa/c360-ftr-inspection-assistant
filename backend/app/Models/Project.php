<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Project extends Model {
    protected $guarded = ["id"];
    public function inspections() { return $this->hasMany(Inspection::class); } public function users() { return $this->belongsToMany(User::class)->withTimestamps(); }
}
