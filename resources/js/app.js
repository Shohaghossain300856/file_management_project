import './bootstrap';
import store from './store.js';
import { createApp } from 'vue';
import { createStore } from 'vuex';
import Home from './components/Home.vue';
import dashboard from './components/Dashboard/index.vue';
import mydrive from './components/MyDrive/Index.vue';
import sharedwithme from './components/shared_with_me/Index.vue';
import trash from './components/Trash/Trash.vue';

const app = createApp({

    components:{
        Home,
        dashboard,
        mydrive,
        sharedwithme,
        trash,
     
    }

});


app.use(store);
app.mount('#app');
