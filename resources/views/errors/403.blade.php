<x-layout.app>
    <x-ui.page-header title="Access denied" subtitle="403 &middot; Restricted page" />

    <x-ui.card>
        <x-ui.empty-state
            title="You do not have access to this page"
            description="Ask the admin if you believe this is a mistake."
        >
            <x-slot:action>
                <x-ui.button :href="route(auth()->user()->homeRoute())">Back to home page</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    </x-ui.card>
</x-layout.app>
