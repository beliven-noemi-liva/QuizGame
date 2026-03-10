<template>
    <Heading>Register</Heading>
    <form @submit.prevent="submit">
        <TextInput
        id="name"
        label="Nome"
        v-model="form.name"
        :error="errors.name?.[0]"
        />

        <TextInput
        id="password"
        label="Password"
        type="password"
        v-model="form.password"
        :error="errors.password?.[0]"
        />

        <div class="mb-4">
        <label for="role" class="text-sky-200 text-sm font-bold mb-2">Ruolo:</label>
        <select id="role" v-model="form.role" class="ml-2 border rounded p-1 border-sky-800 text-sky-200 text-sm">
            <option value="player">Player</option>
            <option value="admin">Admin</option>
        </select>
        </div>
        <div v-if="errors.role" class="text-red-600 text-sm">{{ errors.role[0] }}</div>

        <PrimaryButton type="submit">
            <span >Registrati</span>
        </PrimaryButton>
        <Link href="/login" class="text-sky-200 text-sm font-bold ml-2">Login</Link>
        <div v-if="errors.general" class="text-red-600 mt-2">{{ errors.general }}</div>
    </form>
</template>

<script setup>
    import { ref } from 'vue'
    import { Link } from '@inertiajs/vue3' 
    import TextInput from '@/Components/TextInput.vue'
    import Heading from '@/Components/Heading.vue'
    import PrimaryButton from '@/Components/PrimaryButton.vue'

    const form = ref({
        name: '',
        password: '',
        role: 'player', 
    })
    const errors = ref({})

    const submit = async () => {
    errors.value = {}
    try {
        const res = await fetch('/register-ajax', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        },
        body: JSON.stringify(form.value)
        })

        if (res.ok) {
        window.location.href = '/'
        } else if (res.status === 422) {
        const data = await res.json()
        errors.value = data.errors || {}
        } else {
        errors.value.general = 'Errore sconosciuto'
        }
    } catch (e) {
        errors.value.general = 'Errore di rete'
    }
    }
</script>