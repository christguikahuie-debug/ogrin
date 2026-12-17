<?php
final class HomeController extends Controller {
 // Sert aussi à "réveiller" le serveur gratuit de Render.
 function index() { Room::purgeStale(); $this->json(['name' => 'O’GRIN API', 'online' => User::online()]); }
}
