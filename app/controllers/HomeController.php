<?php
final class HomeController extends Controller {
 function index() { $this->auth(); Room::purgeStale(); $this->view('home', ['page' => 'home', 'online' => User::online()]); }
}
