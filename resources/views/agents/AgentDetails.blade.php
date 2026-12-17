@extends('layouts.app')

@section('title', trans("lang.agent_details"))

@section('content')

   <agent-details :agent="{{ $agentDetails }}"
                     tab_name = "{{$tab_name}}"
                     route_name = "{{$route_name}}"
   ></agent-details>

@endsection
