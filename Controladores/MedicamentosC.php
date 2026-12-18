<?php

class MedicamentosC {

    // =========================================================================
    //  LECTURA DE DATOS
    // =========================================================================
    
    public function ListarMedicamentosC() {
        return MedicamentosM::ListarFarmacosM();
    }

    public function ObtenerAprobadosC() {
        return MedicamentosM::ObtenerTodasPresentacionesAprobadasM();
    }

    public function ObtenerPresentacionesAgrupadasC() {
        return MedicamentosM::ObtenerPresentacionesAprobadasAgrupadasM();
    }
}
